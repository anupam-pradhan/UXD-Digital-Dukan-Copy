<?php

namespace App\Http\Controllers\Web\Admin\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Support\Slugger;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Models\CustomerCopy;
use App\Jobs\CopyCustomerJob;

use App\Services\CustomerPurgeService;
use App\Models\CustomerPurge;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\DB;
use Auth;
use App\Models\CustomerStatus;


class CustomerController extends Controller
{

    private function dispositionOptions(): array {
        return config('dispositions.options', []);
    }
    private function dispositionColors(): array {
        return config('dispositions.colors', []);
    }

    public $fieldPermission = [
        'id' => ['title' => 'ID', 'filter' => false],
        'first_action' => ['title' => 'Action', 'filter' => false],

        'business_name' => ['title' => 'Business Name', 'filter' => true],
        'login_username' => ['title' => 'Login Username', 'filter' => false],
        'password' => ['title' => 'Password', 'filter' => false],
        'phone_number' => ['title' => 'Phone Number', 'filter' => true],
        'whatsapp_number' => ['title' => 'Whatsapp', 'filter' => true],
        'name' => ['title' => 'Customer Name', 'filter' => true],
        'google_map_url' => ['title' => 'Google Map Url', 'filter' => true],
        'instagram_id' => ['title' => 'Instagram Id', 'filter' => true],
        'email' => ['title' => 'Email', 'filter' => true],

        // 'disposition' => ['title' => 'Disposition', 'filter' => true],
        // 'remark'      => ['title' => 'Remark',      'filter' => true],

    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $fieldPermission  = $this->fieldPermission;
        $raw = \DB::table('customer_statuses')
        ->selectRaw('IFNULL(disposition,"") as disposition, COUNT(*) as c')
        ->groupBy('disposition')
        ->pluck('c','disposition');

        $dispositionCounts = [];
        foreach ($this->dispositionOptions() as $opt) {
            $dispositionCounts[$opt] = (int) ($raw[$opt] ?? 0);
        }

        $dispositionColors = $this->dispositionColors();
        $dispositionOptions = $this->dispositionOptions();

        return view('admin.customers.index', compact(
            'fieldPermission','dispositionCounts','dispositionColors','dispositionOptions'
        ));
    }

    public function getCustomersData(Request $request)
    {
        $cols = array_keys(array_filter($this->fieldPermission, function ($meta, $field) {
            return $field !== 'first_action' && $field !== 'login_username';
        }, ARRAY_FILTER_USE_BOTH));
        $cols[] = 'created_at';
        $cols[] = 'username';
        $cols[] = 'userphone';
        $cols[] = 'is_active';

        $query = Customer::select(array_map(function($c){
                    return "customers.$c";
                }, $cols))
                ->leftJoin('customer_statuses as cs','cs.customer_id','=','customers.id')
                ->addSelect([
                    DB::raw('cs.disposition as disposition'),
                    DB::raw('cs.remark as remark'),
                ]);

        foreach ($this->fieldPermission as $field => $meta) {
            if ($field !== 'first_action' && $field !== 'login_username' && $meta['filter'] && $request->filled($field)) {
                $query->where($field, 'like', "%{$request->$field}%");
            }
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59'
            ]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        if ($request->filled('disposition')) {
            $vals = $request->disposition;
            // support: disposition=Prospect or disposition[]=Prospect&disposition[]=Paid or comma CSV
            if (is_string($vals) && str_contains($vals, ',')) {
                $vals = array_map('trim', explode(',', $vals));
            }
            $vals = is_array($vals) ? array_filter($vals) : [$vals];

            if (!empty($vals)) {
                // join-free subquery:
                $query->whereIn('id', function($sq) use ($vals) {
                    $sq->from('customer_statuses')
                    ->select('customer_id')
                    ->whereIn('disposition', $vals);
                });
            }
        }

        $query->orderby('id','desc');

        return DataTables::of($query)
            ->addColumn('login_username', function ($row) {
                return $row->userphone;
            })
            ->addColumn('password', function ($row) {
                if($row->userphone){
                    $url = route('admin.customers.reveal', ['customer' => $row->id]); // fully resolved here
                    return '<button class="btn btn-sm btn-outline-primary js-view-password"
                                data-url="'.e($url).'"
                                data-id="'.$row->id.'">View Password</button>
                            <span class="d-none ms-2" id="pw-'.$row->id.'"></span>';
                }
                return null;

            })
            ->addColumn('first_action', function($row){



                $frontend = env('APP_FRONTEND_URL');
                if($row->userphone){
                    $login_url = $frontend . '/customer/' . urlencode($row->username). "/login";
                    $loginBtn = '<a href="' . $login_url . '" target="_blank" class=" me-1" title="Login" ><i class="bi bi-lock-fill" style="color:blue;"></i></a>';
                    $visit_store_url = $frontend . '/customer/' . urlencode($row->username);
                    $visit_store_btn = '<a href="' . $visit_store_url . '" target="_blank" class=" me-1" title="Visit Store"><i class="bi bi-shop" style="color:orange;"></i></a>';
                }
                else{
                    $loginBtn = "";
                    $visit_store_btn = "";
                }



                return $loginBtn.' '.$visit_store_btn.' '.'<a href="'.route('admin.customers.edit', $row->id).'"><i class="bi bi-pencil-fill" style="color:green;" title="Edit"></i></a>';
            })
            ->addColumn('action', function ($row) {
                $toggleLabel = $row->is_active ? 'Disable' : 'Enable';
                $toggleClass = $row->is_active ? 'btn-outline-secondary' : 'btn-outline-success';
                $toggleBtn = '<button type="button"
                        class="btn btn-sm '.$toggleClass.' js-toggle-active"
                        data-id="'.$row->id.'"
                        data-current="'.(int)$row->is_active.'"
                        data-url="'.route('admin.customers.toggle_active', $row->id).'">
                    '.$toggleLabel.'
                </button>';
                $purgeContentBtn = '<button type="button"
                        class="btn btn-sm btn-outline-warning js-purge-content"
                        data-id="'.$row->id.'"
                        data-username="'.e($row->username).'"
                        data-url="'.route('admin.customers.purge_content', $row->id).'">
                    Delete Content
                </button>';

                $purgeAccountBtn = '<button type="button"
                        class="btn btn-sm btn-outline-danger js-purge-account"
                        data-id="'.$row->id.'"
                        data-username="'.e($row->username).'"
                        data-url="'.route('admin.customers.purge_account', $row->id).'">
                    Delete Account
                </button>';

                $copyBtn = '<a href="javascript:;" type="button"
                        class="btn btn-outline-primary btn-sm js-copy-customer"
                        data-id="'.$row->id.'"
                        data-username="'.e($row->username).'"
                        data-url="'.route('admin.customers.copy', $row->id).'">
                        Clone
                </a>';






                return $toggleBtn.' '.$copyBtn.' '.$purgeContentBtn.' '.$purgeAccountBtn.'
                ';
            })

            ->editColumn('instagram_id', function ($row) {
                $raw = trim((string)($row->instagram_id ?? ''));
                if ($raw === '') return null;

                // normalize handle: strip leading '@', remove spaces
                $handle = preg_replace('/\s+/', '', ltrim($raw, '@'));
                if ($handle === '') return null;

                $url   = 'https://instagram.com/' . rawurlencode($handle);
                $title = 'Instagram: @' . e($handle);

                // NOTE: keeps the same column key 'instagram_id'
                return '<a href="'.e($url).'" target="_blank" rel="noopener" title="'.$title.'">
                    <i class="bi bi-instagram"
                       style="font-size:1.2rem;
                              background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%);
                              -webkit-background-clip: text;
                              -webkit-text-fill-color: transparent;">
                    </i>
                </a>';
            })

            // Render existing google_map_url column as a maps icon link
            ->editColumn('google_map_url', function ($row) {
                $u = trim((string)($row->google_map_url ?? ''));
                if ($u === '') return null;

                // ensure scheme
                if (!preg_match('~^https?://~i', $u)) {
                    $u = 'https://' . ltrim($u, '/');
                }

                $title = 'Open in Google Maps';
                $icon = asset('assets/images/mapLogo.png'); // put the file in /public/icons

                return '<a href="'.e($u).'" target="_blank" rel="noopener" title="'.$title.'">
                            <img src="'.$icon.'" alt="Google Maps" style="width:20px;height:25px;">
                        </a>';
            })
            ->rawColumns(['first_action','login_username', 'action', 'password', 'instagram_id', 'google_map_url'])
            ->make(true);
    }


    public function toggleActive(Request $request, int $id)
    {
        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $customer = Customer::find($id);
        if (! $customer) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
            }
            return redirect()->back()->with('error', 'Customer not found.');
        }

        $target = (bool) $request->boolean('is_active');

        if ((bool) $customer->is_active === $target) {
            // No change; return a clean response
            if ($request->expectsJson()) {
                return response()->json([
                    'status'     => true,
                    'no_change'  => true,
                    'is_active'  => (bool) $customer->is_active,
                    'message'    => 'No change required.',
                ]);
            }
            return redirect()->back()->with('info', 'No change required.');
        }

        $customer->is_active = $target ? 1 : 0;
        $customer->save();

        // Optional: if you want to clear cached pages for this customer:
        // \App\Http\Middleware\CacheApiResponse::clearForSlug($customer->username);

        $msg = $target ? 'Customer enabled.' : 'Customer disabled.';

        if ($request->expectsJson()) {
            return response()->json([
                'status'    => true,
                'is_active' => (bool) $customer->is_active,
                'message'   => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }


    public function getFilterOptions($column)
    {
        if (!array_key_exists($column, $this->fieldPermission)) {
            return response()->json([]);
        }
        $values = Customer::select($column)->distinct()->pluck($column);
        return response()->json($values);
    }

    public function create()
    {
         $dispositionOptions = $this->dispositionOptions(); // use your existing helper
        return view('admin.customers.create', compact('dispositionOptions'));
    }

    public function store(Request $request)
    {
        $admin = $request->user('admin');

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'business_name'   => 'required|string|max:255',
            'username'        => 'required|string|max:255|unique:customers,username',
            // 'phone_number'    => 'required|digits_between:10,11',
            'userphone'       => 'required|digits_between:10,11',
            'whatsapp_number' => 'nullable|digits_between:10,11',
            'email'           => 'nullable|email',
            'password'        => 'required|string|min:6',
            'business_tagline' => 'nullable|string|max:255',
            'instagram_id'    => 'nullable|string|max:255',
            'google_map_url'  => 'nullable|url',
            'youtube_url'     => 'nullable|url',
            'disposition'     => 'required|string|max:255',
            'remarks'         => 'nullable|string|max:2000',
        ]);

        $customer = Customer::create([
            'name'             => $request->name,
            'business_name'    => $request->business_name,
            'username'         => Slugger::uniqueForCustomerBusiness($request->username),
            'phone_number'     => $request->phone_number ?? NULL,
            'userphone'        => $request->userphone,
            'whatsapp_number'  => $request->whatsapp_number,
            'email'            => $request->email,
            'password'         => $request->password,
            'password_enc'         => $request->password,
            'business_tagline' => $request->business_tagline,
            'instagram_id'     => $request->instagram_id,
            'google_map_url'   => $request->google_map_url,
            'youtube_url'      => $request->youtube_url,
            'is_active'        => 1,
            'industry_id'      => 25,
            'admin_id'         => $admin->id,
            'super_reseller_id' => 0,
            'header_template_id' => 1,
            'product_template_id' => 1,
            'logo' => 'https://media.uxdigitaldukaan.app/ux-digital-dukaan/ux-digital-dukaan-placeholders/logo-placeholder.png',
        ]);
        $customer->assignRole('Customer');

        if ($request->filled('disposition') || $request->filled('remarks')) {
            CustomerStatus::updateOrCreate(
                ['customer_id' => $customer->id],  // match by customer
                [
                    'disposition' => $request->input('disposition'),
                    'remark'      => $request->input('remark'),
                ]
            );
        }

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'Customer saved successfully.');
    }

    public function show(string $id)
    {
        $customer = Customer::findOrFail($id);
        $headers  = $this->fieldPermission;
        return view('admin.customers.show', compact('customer', 'headers'));
    }

    public function edit(string $id)
    {
        $customer = Customer::findOrFail($id);
        $dispositionOptions = $this->dispositionOptions();
        $dispositionColors  = $this->dispositionColors();
        $status = CustomerStatus::find($customer->id); // may be null
        return view('admin.customers.create', compact('customer','dispositionOptions','dispositionColors','status'));
    }

    public function update(Request $request, string $id)
    {
        $customer = Customer::findOrFail($id);
        $rules = [
            'name'            => 'required|string|max:255',
            'business_name'   => 'required|string|max:255',
            'username'        => 'required|string|max:255|unique:customers,username,' . $id,
            'userphone'       => 'required|digits_between:10,11',
            'whatsapp_number' => 'nullable|digits_between:10,11',
            'email'           => 'nullable|email',
            'business_tagline'=> 'nullable|string|max:255',
            'instagram_id'    => 'nullable|string|max:255',
            'google_map_url'  => 'nullable|url',
            'youtube_url'     => 'nullable|url',
            'disposition'     => 'required|string|max:255',
            'remark'          => 'nullable|string|max:2000',
        ];

        // 🔑 dynamic password rule
        if (empty($customer->password)) {
            $rules['password'] = 'required|string|min:6';
        } else {
            $rules['password'] = 'sometimes|nullable|string|min:6';
        }

        $validated = $request->validate($rules);



        $data = [
            'name'             => $request->name,
            'business_name'    => $request->business_name,
            'username'         => $request->username,
            'userphone'        => $request->userphone,
            'phone_number'     => $request->phone_number ?? NULL,
            'whatsapp_number'  => $request->whatsapp_number,
            'email'            => $request->email,
            'business_tagline' => $request->business_tagline,
            'instagram_id'     => $request->instagram_id,
            'google_map_url'   => $request->google_map_url,
            'youtube_url'      => $request->youtube_url,
            'is_active'        => $request->has('is_active') ? 1 : 0,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
            $data['password_enc'] = $request->password;
        }

        $customer->update($data);

        CustomerStatus::updateOrCreate(
            ['customer_id' => $customer->id],
            ['disposition' => $request->disposition, 'remark' => $request->remark]
        );


        Role::findOrCreate('Customer', 'customer');

        // Clear cached permissions (safe no-op if not needed)
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Assign only if not already assigned
        if (! $customer->hasRole('Customer')) {
            // If inside any transaction upstream, defer until commit; else assign now
            if (DB::transactionLevel() > 0) {
                DB::afterCommit(fn() => $customer->refresh()->assignRole('Customer'));
            } else {
                $customer->refresh()->assignRole('Customer');
            }
        }

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(string $id)
    {
        $customer = Customer::findOrFail($id);
        $customer->delete();

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    // --------------------------------------------------------------------
    // ⬇️ NEW: Purge actions (queue-based) with proper status checks
    // --------------------------------------------------------------------

    /** Queue "Delete Content" (keep account). */
    public function purgeContent(Request $request, CustomerPurgeService $purgeService, int $id)
    {
        $customer = Customer::find($id);
        if (! $customer) {
            return redirect()->back()->with('error', 'Customer not found.');
        }

        // Prevent duplicates: if something is already queued/running, surface that to the admin
        $existing = CustomerPurge::where('customer_id', $customer->id)
            ->whereIn('status', ['queued','running'])
            ->latest('id')
            ->first();

        if ($existing) {
            return redirect()->back()->with('info',
                "A purge is already {$existing->status} (ID #{$existing->id})."
            );
        }

        $delayDays = (int) $request->query('grace_days', (int) env('PURGE_GRACE_DAYS', 0));
        $scheduled = $delayDays > 0 ? now()->addDays($delayDays) : null;

        $purge = $purgeService->queue(
            $customer,
            'content',
            $request->user('admin')?->id,
            $request->input('reason'),
            $scheduled
        );

        $msg = $scheduled
            ? "Content deletion scheduled for {$scheduled->toDateTimeString()} (purge #{$purge->id})."
            : "Content deletion queued (purge #{$purge->id}).";

        return redirect()->back()->with('success', $msg);
    }

    /** Queue "Delete Account" (hard delete everything, including customer row). */
    public function purgeAccount(Request $request, CustomerPurgeService $purgeService, int $id)
    {
        $customer = Customer::find($id);
        if (! $customer) {
            return redirect()->back()->with('error', 'Customer not found.');
        }

        $existing = CustomerPurge::where('customer_id', $customer->id)
            ->whereIn('status', ['queued','running'])
            ->latest('id')
            ->first();

        if ($existing) {
            return redirect()->back()->with('info',
                "A purge is already {$existing->status} (ID #{$existing->id})."
            );
        }

        $delayDays = (int) $request->query('grace_days', (int) env('PURGE_GRACE_DAYS', 0));
        $scheduled = $delayDays > 0 ? now()->addDays($delayDays) : null;

        $purge = $purgeService->queue(
            $customer,
            'account',
            $request->user('admin')?->id,
            $request->input('reason'),
            $scheduled
        );

        $msg = $scheduled
            ? "Account deletion scheduled for {$scheduled->toDateTimeString()} (purge #{$purge->id})."
            : "Account deletion queued (purge #{$purge->id}).";

        return redirect()->back()->with('success', $msg);
    }

    /** Show purge status (JSON) by purge id. */
    public function showPurgeStatus(int $purgeId)
    {
        $purge = CustomerPurge::findOrFail($purgeId);
        return response()->json([
            'id'          => $purge->id,
            'customer_id' => $purge->customer_id,
            'mode'        => $purge->mode,
            'status'      => $purge->status,
            'scheduled_for'=> $purge->scheduled_for,
            'started_at'  => $purge->started_at,
            'finished_at' => $purge->finished_at,
            'metrics'     => $purge->metrics,
            'error'       => $purge->error,
        ]);
    }

    /** Cancel a queued purge by id (only if still queued). */
    public function cancelPurge(Request $request, int $purgeId)
    {
        $purge = CustomerPurge::findOrFail($purgeId);

        if ($purge->status !== 'queued') {
            return redirect()->back()->with('error', 'This purge cannot be canceled (status: '.$purge->status.').');
        }

        $purge->update(['status' => 'canceled']);
        return redirect()->back()->with('success', 'Purge canceled (ID #'.$purge->id.').');
    }







    public function copy(Request $request, Customer $customer)
    {
        $admin = $request->user('admin');

        $nameAffix  = (string) $request->input('name_affix', ' Copy');
        $slugSuffix = (string) $request->input('slug_suffix', '-copy');
        $queue      = (bool) $request->boolean('queue', true);

        // Block duplicates: see if a queued/running record exists
        $existing = CustomerCopy::where('source_customer_id', $customer->id)
            ->whereIn('status', ['queued','running'])
            ->latest('id')
            ->first();

        if ($existing) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => false,
                    'message' => "A copy is already {$existing->status} (ID #{$existing->id}).",
                ], 409);
            }
            return redirect()->back()->with('info', "A copy is already {$existing->status} (ID #{$existing->id}).");
        }

        // Cache lock for extra safety (10 minutes)
        $lockKey = "customers.copy.lock.source.{$customer->id}";
        $lock = Cache::lock($lockKey, 600);
        if (! $lock->get()) {
            if ($request->expectsJson()) {
                return response()->json(['status'=>false,'message'=>'Another copy is in progress.'], 409);
            }
            return redirect()->back()->with('info', 'Another copy is in progress.');
        }

        try {
            // Precompute a unique username for the clone
            $proposed = $customer->username.'-copy';
            $newUsername = $this->uniqueUsername($proposed);

            // Create tracking row
            $copy = CustomerCopy::create([
                'source_customer_id'   => $customer->id,
                'new_customer_id'      => null,
                'new_username'         => $newUsername,
                'name_affix'           => $nameAffix,
                'slug_suffix'          => $slugSuffix,
                'status'               => 'queued',
                'requested_by_admin_id'=> $admin?->id,
            ]);

            // Queue the job
            CopyCustomerJob::dispatch($copy->id);

            if ($request->expectsJson()) {
                return response()->json([
                    'status'       => true,
                    'message'      => 'Copy queued.',
                    'copy_id'      => $copy->id,
                    'new_username' => $newUsername,
                ], 202);
            }
            return redirect()->back()->with('success', "Copy queued for @{$customer->username} → {$newUsername} (copy #{$copy->id}).");
        } finally {
            optional($lock)->release();
        }
    }

    /** JSON: one copy row, for polling */
    public function showCopyStatus(int $id)
    {
        $copy = CustomerCopy::findOrFail($id);

        return response()->json([
            'id'            => $copy->id,
            'source_id'     => $copy->source_customer_id,
            'new_id'        => $copy->new_customer_id,
            'new_username'  => $copy->new_username,
            'status'        => $copy->status,          // queued|running|finished|failed|canceled
            'metrics'       => $copy->metrics,         // categories/products/images/banners counts
            'error'         => $copy->error,
            'started_at'    => $copy->started_at,
            'finished_at'   => $copy->finished_at,
            // Optional UX fields:
            'phase'         => $copy->metrics['phase'] ?? null,
            'progress'      => $copy->metrics['progress'] ?? null, // if your job computes % directly
        ]);
    }

    /** POST: cancel a queued copy (cannot cancel running safely) */
    public function cancelCopy(int $id)
    {
        $copy = CustomerCopy::findOrFail($id);

        if ($copy->status !== 'queued') {
            return response()->json([
                'status'  => false,
                'message' => 'Only queued copies can be canceled.',
            ], 422);
        }

        $copy->update(['status' => 'canceled']);
        // Also release any pending controller lock defensively (if still held)
        Cache::forget("customers.copy.lock.source.{$copy->source_customer_id}");
        Cache::forget("customers.copy.lock.source.{$copy->source_customer_id}.job");

        return response()->json([
            'status'  => true,
            'message' => 'Copy canceled.',
            'id'      => $copy->id,
        ]);
    }

    /** (Optional) GET: list recent copies for a source customer (for an admin page) */
    public function listCopies(Customer $customer)
    {
        $rows = CustomerCopy::where('source_customer_id', $customer->id)
            ->latest('id')
            ->limit(50)
            ->get(['id','new_customer_id','new_username','status','metrics','error','started_at','finished_at','created_at']);

        return response()->json([
            'status'  => true,
            'copies'  => $rows,
        ]);
    }

    /** (Optional) PATCH: update queued copy parameters before it starts */
    public function updateCopy(Request $request, int $id)
    {
        $copy = CustomerCopy::findOrFail($id);
        if ($copy->status !== 'queued') {
            return response()->json(['status'=>false,'message'=>'Only queued copies can be updated.'], 422);
        }

        $v = Validator::make($request->all(), [
            'new_username' => ['sometimes','string','max:255'],
            'name_affix'   => ['sometimes','string','max:50'],
            'slug_suffix'  => ['sometimes','string','max:50'],
        ])->validate();

        // If changing username, ensure unique
        if (array_key_exists('new_username', $v) && $v['new_username'] !== $copy->new_username) {
            $candidate = \Illuminate\Support\Str::slug($v['new_username'], '-');
            $i = 1; $base = $candidate !== '' ? $candidate : 'copy';
            while (\App\Models\Customer::where('username', $candidate)->exists()) {
                $candidate = $base.'-'.(++$i);
            }
            $v['new_username'] = $candidate;
        }

        $copy->update($v);

        return response()->json(['status'=>true,'message'=>'Copy updated.','copy'=>$copy]);
    }

    /** (Optional) POST: retry a failed copy */
    public function retryCopy(int $id)
    {
        $copy = CustomerCopy::findOrFail($id);
        if ($copy->status !== 'failed' && $copy->status !== 'canceled') {
            return response()->json(['status'=>false,'message'=>'Only failed/canceled copies can be retried.'], 422);
        }

        // Reset status & timestamps; keep same parameters
        $copy->update([
            'status'      => 'queued',
            'started_at'  => null,
            'finished_at' => null,
            'error'       => null,
            // Optionally clear/trim metrics:
            //'metrics'   => null,
        ]);

        // Re-dispatch
        CopyCustomerJob::dispatch($copy->id);

        return response()->json(['status'=>true,'message'=>'Retry queued.','copy_id'=>$copy->id]);
    }

    /** Ensure global-unique usernames */
    private function uniqueUsername(string $base): string
    {
        $slug = Str::slug($base, '-');
        $candidate = $slug !== '' ? $slug : Str::random(6);
        $i = 1;
        while (Customer::where('username', $candidate)->exists()) {
            $i++;
            $candidate = $slug.'-'.$i;
        }
        return $candidate;
    }

    public function revealPassword(Customer $customer)
    {
        // ✅ Only allow admins
        if (!Auth::user('Super Admin')) {
            abort(403, 'Unauthorized');
        }

        return response()->json([
            'password' => $customer->getPlainPasswordForAdmin(), // accessor from model
        ]);
    }

}
