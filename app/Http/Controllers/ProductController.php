<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use App\Http\Requests\ProductRequest;
use App\Models\Subcategory;
use App\Models\Category;
use App\Models\Brand;
use App\Models\UnitMeasure;
use App\Models\ProductDetails;
use App\Models\WareHouse;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use DataTables;
// use Validator;
use Gate;
use App\DataTables\ProductDataTable;
use App\Exports\BranchStockExport;
use App\Exports\BranchStockTemplate;
use App\Imports\ProductImport;
use App\Exports\ProductExport;
use App\Exports\ProductTemplate;
use App\Imports\BranchStockImport;
use App\Models\Branch;
use App\Models\BranchStock;
use Excel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use App\Console\Commands\SyncProducts;
use App\Services\ProductSyncStatus;
use Carbon\Carbon;

class ProductController extends Controller
{
    public function __construct() 
    {     
        $this->middleware('auth');   
        $this->products = new Product();
        $this->path = 'products';
    }
    
    public function index(Request $request)
    {
        abort_if(Gate::denies('product_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $categories = Category::where('active', 'Y')->get();
        $subCategories = Subcategory::where('active', 'Y')->get();
        if(!isCustomerUser()){
            $syncStatus = $this->productSyncStatusForView();
            return view('products.index', compact('categories', 'subCategories', 'syncStatus'));
        }else{
            return $this->dealerCategoryView($categories, $subCategories);
        }
    }

    /** Category cards shown to customer logins; counts match what category.products lists. */
    private function dealerCategoryView($categories, $subCategories)
    {
        $productCounts = $categories->mapWithKeys(fn ($category) => [
            $category->id => Product::inCategory($category->id)->where('active', 'Y')->count(),
        ]);

        return view('products.dealer_product', compact('categories', 'subCategories', 'productCounts'));
    }

    /** CRM "Sync Now" button: runs sync:products right away and returns the new last-sync info. */
    public function syncNow(Request $request)
    {
        abort_if(Gate::denies('product_upload'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if (Cache::has(SyncProducts::RUNNING_KEY)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Product sync is already running. Please wait a few minutes and refresh.',
                'sync' => $this->productSyncStatusForView(),
            ]);
        }

        // ~1800 products: can take a minute or two, so do not let PHP or a closed tab cut it off.
        @set_time_limit(0);
        @ignore_user_abort(true);

        $exitCode = Artisan::call('sync:products', ['--by' => Auth::user()->name ?? 'CRM user']);
        $sync = $this->productSyncStatusForView();

        if ($exitCode === 0) {
            $run = $sync['last_run'];
            $segments = collect($run['segments'] ?? [])->map(fn ($count, $segment) => "$segment $count")->implode(', ');
            $unmapped = implode(', ', array_keys($run['unmapped_groups'] ?? []));
            return response()->json([
                'status' => 'success',
                'message' => "Products synced: {$run['received']} received, {$run['created']} new, {$run['updated']} updated."
                    . ($segments ? " Segments: $segments." : '')
                    . ($unmapped ? " No active segment for $unmapped, so those products are in All." : ''),
                'sync' => $sync,
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Product sync failed: ' . ($sync['last_run']['message'] ?? trim(Artisan::output())),
            'sync' => $sync,
        ]);
    }

    /** Last run / last success with display-ready time strings. */
    private function productSyncStatusForView(): array
    {
        $status = ProductSyncStatus::get();
        foreach (['last_run', 'last_success', 'last_scheduled', 'last_manual'] as $key) {
            if (!empty($status[$key]['at'])) {
                $at = Carbon::parse($status[$key]['at'])->timezone(config('app.timezone'));
                $status[$key]['at_display'] = $at->format('d M Y, h:i A');
                $status[$key]['ago'] = $at->diffForHumans();
            }
        }

        // Next / most recent cron slot (SyncProducts::SCHEDULE_HOURS, Asia/Kolkata like the Kernel entry).
        $now = Carbon::now('Asia/Kolkata');
        $slots = collect([-1, 0, 1])->flatMap(fn ($day) => collect(SyncProducts::SCHEDULE_HOURS)
            ->map(fn ($hour) => $now->copy()->startOfDay()->addDays($day)->setTime($hour, 0)))->sort()->values();
        $next = $slots->first(fn ($slot) => $slot->gt($now));
        $previous = $slots->last(fn ($slot) => $slot->lte($now));
        $status['next_scheduled_display'] = $next->format('d M Y, h:i A');

        // The cron run that should have happened at $previous is missing (30 min grace for a slow sync).
        $lastScheduledAt = !empty($status['last_scheduled']['at']) ? Carbon::parse($status['last_scheduled']['at']) : null;
        $status['scheduled_missed'] = $lastScheduledAt
            && $now->gte($previous->copy()->addMinutes(30))
            && $lastScheduledAt->lt($previous);

        return $status;
    }

    public function productList(ProductDataTable $dataTable, Request $request)
    {
        return $dataTable->render('products.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */


public function create()
{
    abort_if(Gate::denies('product_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    $categories = Category::where('active','Y')->select('id', 'category_name')->get();
    $subcategories = Subcategory::where('active','Y')->select('id', 'subcategory_name')->get();
    $brands = Brand::where('active','Y')->select('id', 'brand_name')->get();
    $units = UnitMeasure::where('active','Y')->select('id', 'unit_name')->get();
    $branches = Branch::where('active','Y')->select('id', 'branch_name')->get();

   $warehouses = WareHouse::orderBy('warehouse_name')->get();

    // dd($warehouses);

    return view('products.create', compact(
        'categories',
        'subcategories',
        'brands',
        'units',
        'branches',
        'warehouses'
    ))->with('products', $this->products);
}

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(ProductRequest $request)
    {
        dd($request);
        try
        { 
            abort_if(Gate::denies('product_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
            $validator = Validator::make($request->all(), [
                'product_code' => 'unique:products',
            ]);
        
            if ($validator->fails()) {
                return redirect()->back()
                            ->withErrors($validator)
                            ->withInput();
            }
            $request['product_image'] = '';
            if($request->file('image')){
                $image = $request->file('image');
                $filename = 'product'.autoIncrementId('Product','id');
                unset($request['image']);
                $request['product_image'] = fileupload($image, $this->path, $filename);
            }
            $warehouseNames = '';

            if (!empty($request->branch_id)) {
                $warehouseNames = WareHouse::whereIn('id', $request->branch_id)
                    ->pluck('warehouse_name')
                    ->implode(',');
            }
            $request['active'] = 'Y';
            $request['created_by'] = Auth::user()->id;
            if($product_id = Product::insertGetId([
                'active'        => 'Y', 
                'product_name'  => !empty($request['product_name']) ? $request['product_name'] :'',
                'product_code'  => !empty($request['product_code']) ? $request['product_code'] :'',
                'branch_id' => $warehouseNames,
                'new_group'  => !empty($request['new_group']) ? $request['new_group'] :'',
                'sub_group'  => !empty($request['sub_group']) ? $request['sub_group'] :'',
                // 'expiry_interval'  => !empty($request['expiry_interval']) ? $request['expiry_interval'] :'',
                // 'expiry_interval_preiod'  => !empty($request['expiry_interval_preiod']) ? $request['expiry_interval_preiod'] :0,
                //'display_name'  => !empty($request['display_name']) ? $request['display_name'] :'',
                'description'   => !empty($request['description']) ? $request['description'] :'',
                'subcategory_id'=> !empty($request['subcategory_id']) ? $request['subcategory_id'] :null,
                'category_id'   => !empty($request['category_id']) ? $request['category_id'] :null,
                'brand_id'      => !empty($request['brand_id']) ? $request['brand_id'] :null,
                'product_image' => !empty($request['product_image']) ? $request['product_image'] :'',
                // 'unit_id'       => !empty($request['unit_id']) ? $request['unit_id'] :null,
                'created_by'    => Auth::user()->id,
                'created_at'    => getcurentDateTime(),
                'specification' => !empty($request['specification']) ? $request['specification'] :'',
                'phase' => !empty($request['phase']) ? $request['phase'] :'',
                'sap_code' => !empty($request['sap_code']) ? $request['sap_code'] :'',
                'part_no'       => !empty($request['part_no']) ? $request['part_no'] :'',
                'product_no'    => !empty($request['product_no']) ? $request['product_no'] :'',
                'model_no'      => !empty($request['model_no']) ? $request['model_no'] :'',
                'hsn_sac'      => isset($row['hsn_sac']) ? $row['hsn_sac'] :null,
                'hsn_sac_no'      => isset($row['hsn_sac_no']) ? $row['hsn_sac_no'] :null,
                'suc_del'  => !empty($request['suc_del']) ? $request['suc_del'] :'',
                
            ]))
            {
                if(!empty($request['detail']))
                {
                    $details = collect([]);
                    foreach ($request['detail'] as $key => $rows) {
                        // $price = 0;

                        $rows['mrp'] = $rows['price'] ?? 0;

                        if(!empty($rows['price'])){

                            $price = $rows['price'];

                            if(!empty($request['gst']) && $request['gst'] > 0){
                                $price = (
                                    $rows['price'] +
                                    (($rows['price'] * $request['gst']) / 100)
                                );
                            }

                            if(!empty($request['discount']) && $request['discount'] > 0){
                                $price = (
                                    $price -
                                    (($rows['price'] * $request['discount']) / 100)
                                );
                            }
                        }
                        $details->push([
                            'active'        => 'Y',
                            'product_id'    => $product_id,
                            'detail_title'  => !empty($rows['detail_title']) ? $rows['detail_title'] :'',
                            'detail_description' => !empty($rows['detail_description']) ? $rows['detail_description'] :'',
                            'detail_image'  => !empty($rows['detail_image']) ? $rows['detail_image'] :'',
                            'mrp' => !empty($rows['price']) ? $rows['price'] : 0.00,

                            'price' => !empty($rows['price']) ? $rows['price'] : 0.00,
                            //'price'     => $price,
                            'selling_price' => !empty($rows['selling_price']) ? $rows['selling_price'] :$rows['mrp'],
                            'discount' => !empty($request['discount']) ? $request['discount'] :0.00,
                            'max_discount' => !empty($request['max_discount']) ? $request['max_discount'] :0.00,
                            'rmc' => !empty($request['rmc']) ? $request['rmc'] :0.00,
                            'gst'       => !empty($request['gst']) ? $request['gst'] :0,
                            'hsn_code'      => !empty($rows['hsn_code']) ? $rows['hsn_code'] :null,
                            'ean_code'      => !empty($rows['ean_code']) ? $rows['ean_code'] :null,
                            'isprimary'      => !empty($rows['isprimary']) ? $rows['isprimary'] :0,
                            'top_sku'          => !empty($rows['top_sku']) ? $rows['top_sku'] :null,
                            'budget_for_month' => !empty($rows['budget_for_month']) ? $rows['budget_for_month'] :null,
                            'created_at'    => getcurentDateTime(),
                            'updated_at'    => getcurentDateTime(),
                        ]);
                    }

                    if(!empty($details))
                    {
                        ProductDetails::insert($details->toArray());
                    }
                }
              return Redirect::to('products')->with('message_success', 'Product Store Successfully');
            }
            return redirect()->back()->with('message_danger', 'Error in Product Store')->withInput();  
        }         
        catch(\Exception $e)
        {
          return redirect()->back()->withErrors($e->getMessage())->withInput();
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Category  $category
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        abort_if(Gate::denies('product_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $id = decrypt($id);
        $products = Product::find($id);
        return view('products.show')->with('products',$products);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Category  $category
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        abort_if(Gate::denies('product_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $id = decrypt($id);
        $products = Product::with('productdetails')->find($id);
        $categories = Category::where('active','=','Y')->select('id', 'category_name')->get();
        $subcategories = Subcategory::where('active','=','Y')->select('id', 'subcategory_name')->get();
        $brands = Brand::where('active','=','Y')->select('id', 'brand_name')->get();
        $units = UnitMeasure::where('active','=','Y')->select('id', 'unit_name')->get();
        $branches = Branch::where('active','=','Y')->select('id', 'branch_name')->get();
        $warehouses = WareHouse::orderBy('warehouse_name')->get();
        // dd($products);
        return view('products.create',compact('categories','subcategories','brands','units', 'branches','warehouses') )->with('products',$products);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Category  $category
     * @return \Illuminate\Http\Response
     */
    public function update(ProductRequest $request, $id)
    {

    // dd($request);
        try
        { 
            $warehouseNames = '';

            if (!empty($request->branch_id)) {
                $warehouseNames = WareHouse::whereIn('id', $request->branch_id)
                    ->pluck('warehouse_name')
                    ->implode(',');
            }
            abort_if(Gate::denies('product_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
            $validator = Validator::make($request->all(), [
                'product_code' => 'unique:products,product_code,'.decrypt($id),
            ]);
        
            if ($validator->fails()) {
                return redirect()->back()
                            ->withErrors($validator)
                            ->withInput();
            }

            // dd($warehouseNames);
            $id = decrypt($id);
            $product = Product::find($id);
            $product->product_name = !empty($request['product_name'])? $request['product_name'] :'';
            $product->product_code = !empty($request['product_code'])? $request['product_code'] :'';
            $product->branch_id = $warehouseNames;
            $product->new_group = !empty($request['new_group'])? $request['new_group'] :'';
            $product->sub_group = !empty($request['sub_group'])? $request['sub_group'] :'';
            // $product->expiry_interval = !empty($request['expiry_interval'])? $request['expiry_interval'] :'';
            // $product->expiry_interval_preiod = !empty($request['expiry_interval_preiod'])? $request['expiry_interval_preiod'] :0;
            //$product->display_name = !empty($request['display_name']) ? $request['display_name'] :'';
            $product->description = !empty($request['description']) ? $request['description'] :'';
            $product->subcategory_id = !empty($request['subcategory_id']) ? $request['subcategory_id'] :null;
            // $product->category_id = !empty($request['category_id']) ? $request['category_id'] :null;
            $product->brand_id = !empty($request['brand_id']) ? $request['brand_id'] :null;
            // $product->unit_id = !empty($request['unit_id']) ? $request['unit_id'] :null;
            $product->specification = !empty($request['specification']) ? $request['specification'] :'';
            $product->phase = !empty($request['phase']) ? $request['phase'] :'';
            $product->sap_code = !empty($request['sap_code']) ? $request['sap_code'] :'';
            $product->part_no = !empty($request['part_no']) ? $request['part_no'] :'';
            $product->product_no = !empty($request['product_no']) ? $request['product_no'] :'';
            $product->model_no = !empty($request['model_no']) ? $request['model_no'] :'';
            $product->hsn_sac = !empty($request['hsn_sac']) ? $request['hsn_sac'] :'';
            $product->hsn_sac_no = !empty($request['hsn_sac_no']) ? $request['hsn_sac_no'] :'';
            $product->suc_del  = !empty($request['suc_del']) ? $request['suc_del'] :'';
            if($request->file('image')){
                $image = $request->file('image');
                $filename = 'category'.$id;
                unset($request['image']);
                $product->product_image = fileupload($image, $this->path, $filename);
            }
            $product->updated_by = Auth::user()->id;
            if($product->save())
            {
                if(!empty($request['detail']))
                {
                    $details = collect([]);
                    // $detailsids = $request['detail']->get('detail_id');
                    // ProductDetails::whereNotIn('id',$detailsids)->delete();
                    foreach ($request['detail'] as $key => $rows) {
                        // $price = $rows['mrp'];
                        // if(!empty($rows['mrp'])){
                        //     $price = $rows['mrp'];
                            // if(!empty($request['gst']) && $request['gst'] > 0){
                            //     $price = ($rows['mrp']+(($rows['mrp']*$request['gst'])/100));
                            // }
                            // if(!empty($request['discount']) && $request['discount'] > 0){
                            //     $price = ($price-(($rows['mrp']*$request['discount'])/100));
                            // }
                        // }

                        if(!empty($rows['price'])){
                            $price = $rows['price'];
                        }
                        // dd($rows, $request->all());
                        if(empty($rows['detail_id']))
                        {
                            $details->push([
                                'active'        => 'Y',
                                'product_id'    => $id,
                                'detail_title'  => !empty($rows['detail_title']) ? $rows['detail_title'] :'',
                                'detail_description' => !empty($rows['detail_description']) ? $rows['detail_description'] :'',
                                'detail_image'  => !empty($rows['detail_image']) ? $rows['detail_image'] :'',
                                'mrp'       => !empty($rows['mrp']) ? $rows['mrp'] :0.00,
                                'price'     => !empty($rows['price']) ? $rows['price'] :0.00,
                                //'price'     => $price,
                                'selling_price' => !empty($rows['selling_price']) ? $rows['selling_price'] :0.00,
                                'discount' => !empty($request['discount']) ? $request['discount'] :0.00,
                                'max_discount' => !empty($request['max_discount']) ? $request['max_discount'] :0.00,
                                'rmc' => !empty($request['rmc']) ? $request['rmc'] :0.00,
                                'gst'       => !empty($request['gst']) ? $request['gst'] :0,
                                'hsn_code'      => !empty($rows['hsn_code']) ? $rows['hsn_code'] :null,
                                'ean_code'      => !empty($rows['ean_code']) ? $rows['ean_code'] :null,
                                'top_sku'          => !empty($request['top_sku']) ? $request['top_sku'] :null,
                                'budget_for_month' => !empty($request['budget_for_month']) ? $request['budget_for_month'] :null,
                                'created_at'    => getcurentDateTime(),
                                'updated_at'    => getcurentDateTime(),
                            ]);
                        }
                        else
                        {
                            ProductDetails::where('id',$rows['detail_id'])->update([
                                'detail_title'  => isset($rows['detail_title']) ? $rows['detail_title'] :'',
                                'detail_description' => isset($rows['detail_description']) ? $rows['detail_description'] :'',
                                'detail_image'  => isset($rows['detail_image']) ? $rows['detail_image'] :'',
                                'mrp' => $rows['price'] ?? 0.00,

                                'price' => $rows['price'] ?? 0.00,
                                // 'price'     => isset($rows['price']) ? $rows['price'] :0.00,
                                // 'price'     => isset($rows['mrp']) ? $rows['mrp'] :0.00,
                                'selling_price' => isset($rows['selling_price']) ? $rows['selling_price'] :0.00,
                                'discount' => isset($request['discount']) ? $request['discount'] :0.00,
                                'max_discount' => isset($request['max_discount']) ? $request['max_discount'] :0.00,
                                'rmc' => isset($request['rmc']) ? $request['rmc'] :0.00,
                                'gst'       => isset($request['gst']) ? $request['gst'] :0,
                                'top_sku'          => !empty($request['top_sku']) ? $request['top_sku'] :null,
                                'budget_for_month' => !empty($request['budget_for_month']) ? $request['budget_for_month'] :null,
                                'hsn_code'      => isset($rows['hsn_code']) ? $rows['hsn_code'] :null,
                                'ean_code'      => isset($rows['ean_code']) ? $rows['ean_code'] :null,
                                'updated_at'    => getcurentDateTime(),
                            ]);
                        }
                    }

                    if(!empty($details))
                    {
                        ProductDetails::insert($details->toArray());
                    }
                }
                
              return Redirect::to('products')->with('message_success', 'Product Update Successfully');
            }
            return redirect()->back()->with('message_danger', 'Error in Category Update')->withInput();
        }         
        catch(\Exception $e)
        {
          return redirect()->back()->withErrors($e->getMessage())->withInput();
        }

    }

    public function destroy($id)
    {
        abort_if(Gate::denies('product_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        ProductDetails::where('product_id',$id)->delete();
        $product = Product::find($id);
        if($product->delete())
        {
            return response()->json(['status' => 'success','message' => 'Product deleted successfully!']);
        }
        return response()->json(['status' => 'error','message' => 'Error in User Delete!']);
    }
    
    public function active(Request $request)
    {
        if(Product::where('id',$request['id'])->update(['active' => ($request['active'] == 'Y') ? 'N' :'Y']))
        {
            $message = ($request['active'] == 'Y') ? 'Inactive' :'Active';
            return response()->json(['status' => 'success','message' => 'Product '.$message.' Successfully!']);
        }
        return response()->json(['status' => 'error','message' => 'Error in Status Update']);
    }
    /** Remove a product from NPD (or put it back to the automatic NPD rule). */
    public function npd(Request $request)
    {
        abort_if(Gate::denies('product_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $request->validate(['id' => 'required|integer', 'npd' => 'required|in:0,1']);
        $product = Product::findOrFail($request->id);

        $wantNpd = (int) $request->npd === 1;
        if ($wantNpd) {
            $launch = $product->effective_launch_date;
            if (!$launch || $launch->lt(Product::npdCutoff())) {
                return response()->json(['status' => 'error', 'message' => 'Only products launched in the last ' . Product::NPD_MONTHS . ' months can be tagged NPD.'], 422);
            }
        }

        $product->forceFill([
            'npd_excluded' => !$wantNpd,
            'npd_updated_by' => auth()->id(),
            'npd_updated_at' => now(),
        ])->save();

        return response()->json([
            'status' => 'success',
            'message' => $wantNpd ? 'Product tagged as NPD' : 'Product removed from NPD (now Existing)',
        ]);
    }

    public function upload(Request $request) 
    {
        abort_if(Gate::denies('product_upload'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        Excel::import(new ProductImport,request()->file('import_file'));
        return back();
    }
    public function download(Request $request)
    {
        abort_if(Gate::denies('product_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new ProductExport($request), 'products.xlsx');
    }
    public function template()
    {
        abort_if(Gate::denies('product_template'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new ProductTemplate, 'products.xlsx');
    }

    // public function stockInfo(Request $request)
    // {
    //     $products = ProductDetails::select('id','product_id','stock_qty','detail_title','mrp')->get();
    //     return view('products.stock',compact('products') );
    // }

    // public function stockUpdate(Request $request)
    // {
    //     foreach ($request['detail'] as $key => $rows) {
    //         ProductDetails::where('id',$rows['detail_id'])->update([
    //             'stock_qty'      => isset($rows['stock_qty']) ? $rows['stock_qty'] :null,
    //             'updated_at'    => getcurentDateTime(),
    //         ]);
    //     }
    //     return Redirect::to('stockinfo')->with('message_success', 'Product Update Successfully');
    // }

    public function production(Request $request)
    {
        $products = ProductDetails::select('id','product_id','production_qty','detail_title','mrp')->get();
        return view('products.production',compact('products') );
    }

    public function productionUpdate(Request $request)
    {
        foreach ($request['detail'] as $key => $rows) {
            ProductDetails::where('id',$rows['detail_id'])->update([
                'production_qty'      => isset($rows['production_qty']) ? $rows['production_qty'] :null,
                'updated_at'    => getcurentDateTime(),
            ]);
        }
        return Redirect::to('production')->with('message_success', 'Product Update Successfully');
    }

    public function checkProductCode(Request $request){
        $check_code = Product::where('product_code', $request->product_code)->first();
        if($check_code){
            return false;
        }else{
            return true;
        }
    }

    public function stock(Request $request)
    {
        $userids = getUsersReportingToAuth();
        $branches = Branch::where('active', 'Y')->latest()->get();

        if ($request->ajax()) {
            $data = BranchStock::with('branch','division', 'warehouse')->select(
                'division_id',
                'branch_id',
                'warehouse_id',
                'year',
                'quarter',
                DB::raw('SUM(amount) as total_amounts'),
                DB::raw('GROUP_CONCAT(amount) as amounts'),
                DB::raw('GROUP_CONCAT(days) as days'),
                DB::raw('JSON_OBJECTAGG(days, amount) as day_amount_pairs'),
            );
            if($request->branch_id && !empty($request->branch_id)){
                $data->where('branch_id', $request->branch_id);
            }
            $data = $data->groupBy('division_id','branch_id', 'year', 'quarter', 'warehouse_id');
            
            return Datatables::of($data)
                ->addIndexColumn()
                ->addColumn('first_slot', function ($data) {
                    $day_wise_amount_array = json_decode($data->day_amount_pairs, true);
                    return $day_wise_amount_array['0-30']??'0';
                })
                ->addColumn('second_slot', function ($data) {
                    $day_wise_amount_array = json_decode($data->day_amount_pairs, true);
                    return $day_wise_amount_array['31-60']??'0';
                })
                ->addColumn('thired_slot', function ($data) {
                    $day_wise_amount_array = json_decode($data->day_amount_pairs, true);
                    return $day_wise_amount_array['61-90']??'0';
                })
                ->addColumn('fourth_slot', function ($data) {
                    $day_wise_amount_array = json_decode($data->day_amount_pairs, true);
                    return $day_wise_amount_array['91-150']??'0';
                })
                ->addColumn('fifth_slot', function ($data) {
                    $day_wise_amount_array = json_decode($data->day_amount_pairs, true);
                    return $day_wise_amount_array['150']??'0';
                })

                ->rawColumns(['first_slot','second_slot','thired_slot','fourth_slot','fifth_slot'])
                ->make(true);
        }

        return view('products.stock', compact('branches'));
    }

    public function stock_upload(Request $request)
    {
        abort_if(Gate::denies('stock_upload'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        Excel::import(new BranchStockImport, request()->file('import_file'));

        return back()->with('success', 'Primary Sales Import successfully !!');
    }

    public function stock_template(Request $request)
    {
        abort_if(Gate::denies('stock_template'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new BranchStockTemplate, 'branch_stock_template.xlsx');
    }

    public function stock_download(Request $request)
    {
        abort_if(Gate::denies('stock_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new BranchStockExport($request), 'stock.xlsx');
    }

    public function dealer_product(Request $request)
    {
        $categories = Category::where('active', 'Y')->get();
        $subCategories = Subcategory::where('active', 'Y')->get();

        return $this->dealerCategoryView($categories, $subCategories);
    }

    /** Read-only product list for customer logins: the page, and its DataTables rows when called by ajax. */
    public function dealer_product_list(Request $request, $category_id)
    {
        $category = Category::where('active', 'Y')->findOrFail($category_id);
        $products = Product::inCategory($category->id)->where('products.active', 'Y');

        if (!$request->ajax()) {
            $segments = Subcategory::where('active', 'Y')
                ->where('subcategory_name', '!=', 'All')
                ->whereIn('id', (clone $products)->select('subcategory_id'))
                ->orderBy('subcategory_name')
                ->get(['id', 'subcategory_name']);

            return view('products.dealer_product_list', compact('category', 'segments'));
        }

        $products->with('subcategories', 'productpriceinfo:id,product_id,mrp')
            ->select('products.id', 'product_code', 'product_name', 'product_image', 'subcategory_id', 'hsn_sac_no', 'launch_date', 'npd_excluded');
        if ($request->filled('subcategory_id')) {
            $products->where('subcategory_id', $request->subcategory_id);
        }

        $canView = Auth::user()->can('product_show');

        return Datatables::of($products)
            ->addIndexColumn()
            ->addColumn('image', function ($row) {
                $image = uploadedImageUrl($row->product_image);
                return '<span class="pc-thumb"><i class="material-icons" aria-hidden="true">inventory_2</i>'
                    . ($image !== '' ? '<img src="' . e($image) . '" alt="" loading="lazy" class="imageDisplayModel" onerror="this.remove()">' : '')
                    . '</span>';
            })
            ->editColumn('product_name', fn ($row) => e($row->product_name)
                . ($row->is_npd ? ' <span class="pc-new" title="Launched in the last ' . Product::NPD_MONTHS . ' months">New</span>' : ''))
            ->addColumn('segment', fn ($row) => $row->subcategories->subcategory_name ?? '')
            // hsn_sac_no holds the pack size (SAP zwmpack / "Pack Size" in the import)
            ->addColumn('pack_size', fn ($row) => trim((string) $row->hsn_sac_no) ?: '—')
            ->addColumn('mrp', function ($row) {
                $mrp = (float) ($row->productpriceinfo->mrp ?? 0);
                return $mrp > 0 ? '₹ ' . number_format($mrp, 2) : '—';
            })
            ->addColumn('action', fn ($row) => $canView
                ? '<a href="' . url('products/' . encrypt($row->id)) . '" class="btn btn-theme btn-just-icon btn-sm" title="View details"><i class="material-icons">visibility</i></a>'
                : '')
            ->rawColumns(['image', 'product_name', 'action'])
            // send only what the list shows, not the whole product record
            ->only(['DT_RowIndex', 'image', 'product_code', 'product_name', 'segment', 'pack_size', 'mrp', 'action'])
            ->make(true);
    }

    /**
     * Product search of the order form (select2 format). Every typed word must be in the name or code,
     * with or without dashes ("ek4344" finds "EK-4344"). The segment is optional.
     */
    public function searchProducts(Request $request)
    {
        $segment = Subcategory::find((int) $request->input('subcategory_id'));
        $words = preg_split('/\s+/', str_replace('-', '', (string) $request->input('term')), -1, PREG_SPLIT_NO_EMPTY);

        $query = Product::with('subcategories', 'productdetails')
            ->where('products.active', 'Y')
            // "All" only holds the products SAP gives no segment for; picked as a filter it means every product
            ->when($segment && strcasecmp(trim($segment->subcategory_name), 'All') !== 0, fn ($q) => $q->where('subcategory_id', $segment->id));
        foreach ($words as $word) {
            $like = '%' . addcslashes($word, '\\%_') . '%';
            $query->where(fn ($q) => $q
                ->whereRaw("REPLACE(product_name, '-', '') LIKE ?", [$like])
                ->orWhereRaw("REPLACE(product_code, '-', '') LIKE ?", [$like]));
        }

        $products = $query->select('id', 'product_name', 'product_code', 'subcategory_id', 'hsn_sac_no')
            ->orderBy('product_name')->orderBy('id')
            ->simplePaginate(20);

        return response()->json([
            'results' => $products->map(fn ($product) => [
                'id' => $product->id,
                'text' => $product->product_name . ($product->product_code ? ' (' . $product->product_code . ')' : ''),
                'name' => $product->product_name,
                'code' => $product->product_code,
                'subcategory_id' => $product->subcategory_id,
                'segment' => $product->subcategories->subcategory_name ?? '',
                'pack_size' => $product->packSize(),
                'price' => (float) ($product->productdetails->first()->price ?? 0),
            ])->values(),
            'pagination' => ['more' => $products->hasMorePages()],
        ]);
    }

     public function getProductsBySubcategory(Request $request)
{
    $products = Product::with('productdetails')
    ->where('subcategory_id', $request->subcategory_id)
    ->select(
        'id',
        'product_name',
        'product_image',
        'display_name',
        'product_code',
        'subcategory_id',
        'hsn_sac',
        'hsn_sac_no'
    )
    ->get()
    ->map(function ($product) {

        $detail = $product->productdetails->first();

        return [
            'id' => $product->id,
            'product_name' => $product->product_name,
            'product_image' => $product->product_image,
            'display_name' => $product->display_name,
            'product_code' => $product->product_code,
            'subcategory_id' => $product->subcategory_id,
            'hsn_sac' => $product->hsn_sac,
            'pack_size' => $product->packSize(),

            'price' => $detail->price ?? 0,
            'mrp' => $detail->mrp ?? 0,
            'gst' => $detail->gst ?? 0,
            'selling_price' => $detail->selling_price ?? 0,
        ];
    });

return response()->json([
    'products' => $products
]);
}
}
