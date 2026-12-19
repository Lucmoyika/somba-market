<?php

namespace App\Http\Controllers\Vendor;

use App\Catalog\CatalogImportParser;
use App\Catalog\CatalogImportService;
use App\Http\Controllers\Controller;
use App\Models\CatalogImport;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;

class CatalogImportController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $this->vendorFor($request);
        $imports = CatalogImport::query()
            ->where('vendor_id', $vendor->id)
            ->with('store:id,name')
            ->latest()
            ->limit(20)
            ->get();
        $preview = null;

        if ($request->filled('import')) {
            $preview = CatalogImport::query()
                ->where('vendor_id', $vendor->id)
                ->findOrFail($request->integer('import'));
        }

        return view('vendor.catalog-imports.index', [
            'imports' => $imports,
            'preview' => $preview,
            'stores' => Store::query()
                ->where('vendor_id', $vendor->id)
                ->where('is_demo', false)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function preview(
        Request $request,
        CatalogImportParser $parser,
        CatalogImportService $imports,
    ): RedirectResponse {
        $vendor = $this->vendorFor($request);
        $validated = $request->validate([
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt,json,xlsx'],
        ]);
        $store = Store::query()
            ->where('vendor_id', $vendor->id)
            ->where('is_demo', false)
            ->findOrFail($validated['store_id']);
        $parsed = $parser->parse($validated['file']);
        if ($parsed['rows'] === []) {
            throw ValidationException::withMessages(['file' => __('The catalog file does not contain any product rows.')]);
        }
        $rows = $imports->inspect($parsed['rows']);

        $catalogImport = CatalogImport::query()->create([
            'vendor_id' => $vendor->id,
            'store_id' => $store->id,
            'uploaded_by' => $request->user()->id,
            'format' => $parsed['format'],
            'status' => CatalogImport::STATUS_PREVIEWED,
            'row_count' => count($rows),
            'rows' => $rows,
        ]);

        return to_route('vendor.catalog-imports.index', ['import' => $catalogImport->id])
            ->with('status', __('Import preview created. Review all validation results before importing.'));
    }

    public function confirm(
        Request $request,
        CatalogImport $catalogImport,
        CatalogImportService $imports,
    ): RedirectResponse {
        $vendor = $this->vendorFor($request);

        DB::transaction(function () use ($request, $vendor, $catalogImport, $imports): void {
            $catalogImport = CatalogImport::query()
                ->where('vendor_id', $vendor->id)
                ->whereKey($catalogImport->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($catalogImport->status !== CatalogImport::STATUS_PREVIEWED) {
                throw new HttpException(409, __('This catalog import has already been processed.'));
            }

            $store = Store::query()
                ->where('vendor_id', $vendor->id)
                ->where('is_demo', false)
                ->findOrFail($catalogImport->store_id);
            $rows = $imports->inspect($catalogImport->rows);

            if ($imports->hasErrors($rows)) {
                throw ValidationException::withMessages([
                    'import' => __('Correct every invalid row and upload a corrected file before importing.'),
                ]);
            }

            foreach ($rows as $row) {
                $data = $row['data'];
                $categoryId = Category::query()
                    ->where('slug', $data['category_slug'])
                    ->where('is_active', true)
                    ->value('id');

                if ($categoryId === null) {
                    throw ValidationException::withMessages([
                        'import' => __('A category became unavailable. Upload a corrected catalog preview.'),
                    ]);
                }

                $store->products()->create([
                    'category_id' => $categoryId,
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'],
                    'sku' => $data['sku'] !== '' ? $data['sku'] : null,
                    'price' => $data['price'],
                    'currency' => $data['currency'],
                    'stock' => (int) $data['stock'],
                    'is_demo' => false,
                    'is_featured' => false,
                    'status' => Product::STATUS_DRAFT,
                ]);
            }

            $catalogImport->update([
                'rows' => $rows,
                'status' => CatalogImport::STATUS_IMPORTED,
                'imported_at' => now(),
            ]);
        });

        return to_route('vendor.catalog-imports.index', ['import' => $catalogImport->id])
            ->with('status', __('Products imported as drafts. An administrator must moderate them before publication.'));
    }

    private function vendorFor(Request $request): Vendor
    {
        return Vendor::query()->where('user_id', $request->user()->id)->firstOrFail();
    }
}
