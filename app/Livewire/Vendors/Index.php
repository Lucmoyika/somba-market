<?php

namespace App\Livewire\Vendors;

use App\Models\Vendor;
use App\Models\User;
use App\Services\VendorService;
use App\Support\PaginationSize;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public int $perPage = 10;

    public string $search = '';

    public string $status = '';

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $phone = '';

    public string $email = '';

    public int|string $user_id = '';

    public string $formStatus = 'pending';

    /**
     * @var array<int, string>
     */
    public array $reviewReasons = [];

    public ?int $editingId = null;

    public function mount(): void
    {
        $status = request()->query('status');
        if (is_string($status) && in_array($status, [
            Vendor::STATUS_PENDING,
            Vendor::STATUS_UNDER_REVIEW,
            Vendor::STATUS_NEEDS_INFORMATION,
            Vendor::STATUS_REJECTED,
            Vendor::STATUS_ACTIVE,
            Vendor::STATUS_SUSPENDED,
        ], true)) {
            $this->status = $status;
        }

        $this->resetForm();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->validateOnly('perPage');
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('viewAny', Vendor::class);

        $user = auth()->user();

        $vendors = Vendor::query()
            ->where('is_demo', false)
            ->when($user && $user->hasRole('vendor') && ! $user->hasAnyRole(['admin', 'super_admin']), function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->when($this->search !== '', function ($query) {
                $search = trim($this->search);
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($this->status !== '', function ($query) {
                $query->where('status', $this->status);
            })
            ->latest()
            ->paginate($this->perPage)
            ->withQueryString();

        return view('livewire.vendors.index', compact('vendors'));
    }

    public function submit(VendorService $vendorService): void
    {
        if ($this->editingId) {
            $vendor = Vendor::findOrFail($this->editingId);
            abort_if($vendor->is_demo, 404);
            Gate::authorize('update', $vendor);
            $data = $this->validate();
            unset($data['formStatus']);
            $vendorService->update($vendor, $data, $this->authorizedActor());
            session()->flash('success', 'Vendor updated successfully.');
        } else {
            Gate::authorize('create', Vendor::class);
            $data = $this->validate();
            $data['status'] = $data['formStatus'];
            unset($data['formStatus']);
            $vendorService->create($data, $this->authorizedActor());
            session()->flash('success', 'Vendor created successfully.');
        }

        $this->resetForm();
        $this->dispatch('$refresh');
    }

    public function edit(Vendor $vendor): void
    {
        abort_if($vendor->is_demo, 404);
        Gate::authorize('update', $vendor);

        $this->editingId = $vendor->id;
        $this->name = $vendor->name;
        $this->slug = $vendor->slug;
        $this->description = $vendor->description ?? '';
        $this->phone = $vendor->phone ?? '';
        $this->email = $vendor->email ?? '';
        $this->user_id = (string) $vendor->user_id;
        $this->formStatus = $vendor->status;
    }

    public function activate(Vendor $vendor, VendorService $vendorService): void
    {
        abort_if($vendor->is_demo, 404);
        Gate::authorize('activate', $vendor);
        $vendorService->activate($vendor, $this->authorizedActor());
        session()->flash('success', 'Vendor activated successfully.');
        $this->dispatch('$refresh');
    }

    public function suspend(Vendor $vendor, VendorService $vendorService): void
    {
        abort_if($vendor->is_demo, 404);
        Gate::authorize('suspend', $vendor);
        $vendorService->suspend($vendor, $this->authorizedActor());
        session()->flash('success', 'Vendor suspended successfully.');
        $this->dispatch('$refresh');
    }

    public function markUnderReview(Vendor $vendor, VendorService $vendorService): void
    {
        $this->authorizeReview($vendor);
        $vendorService->markUnderReview($vendor, $this->authorizedActor());
        session()->flash('success', 'Vendor application moved to review.');
        $this->dispatch('$refresh');
    }

    public function requestInformation(Vendor $vendor, VendorService $vendorService): void
    {
        $this->authorizeReview($vendor);
        $reason = $this->validatedReviewReason($vendor);
        $vendorService->requestInformation($vendor, $this->authorizedActor(), $reason);
        unset($this->reviewReasons[$vendor->id]);
        session()->flash('success', 'Additional information requested.');
        $this->dispatch('$refresh');
    }

    public function reject(Vendor $vendor, VendorService $vendorService): void
    {
        $this->authorizeReview($vendor);
        $reason = $this->validatedReviewReason($vendor);
        $vendorService->reject($vendor, $this->authorizedActor(), $reason);
        unset($this->reviewReasons[$vendor->id]);
        session()->flash('success', 'Vendor application rejected.');
        $this->dispatch('$refresh');
    }

    private function authorizeReview(Vendor $vendor): void
    {
        abort_if($vendor->is_demo, 404);
        Gate::authorize('activate', $vendor);
    }

    private function authorizedActor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function validatedReviewReason(Vendor $vendor): string
    {
        $field = 'reviewReasons.'.$vendor->id;
        $validated = $this->validate([
            $field => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        return trim($validated['reviewReasons'][$vendor->id]);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
        $this->description = '';
        $this->phone = '';
        $this->email = '';
        $this->user_id = '';
        $this->formStatus = 'pending';
    }

    protected function rules(): array
    {
        return [
            'perPage' => ['required', 'integer', Rule::in(PaginationSize::OPTIONS)],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('vendors', 'slug')->ignore($this->editingId)],
            'description' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'formStatus' => ['required', 'in:pending,active,suspended'],
        ];
    }
}
