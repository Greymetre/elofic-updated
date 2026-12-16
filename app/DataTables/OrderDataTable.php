<?php

namespace App\DataTables;

use App\Models\Order;
use App\Models\ParentDetail;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;

use Illuminate\Support\Facades\Auth;

class OrderDataTable extends DataTable
{

    public function dataTable($query)
    {

    
        return datatables()
            ->eloquent($query)
            ->addIndexColumn()
            ->editColumn('created_at', function ($data) {
                return isset($data->created_at) ? showdatetimeformat($data->created_at) : '';
            })
            ->editColumn('total_gst', function ($data) {
                return $data->gst5_amt + $data->gst12_amt + $data->gst18_amt + $data->gst28_amt;
            })
            ->editColumn('statusname.status_name', function ($data) {
                return $data->dispatch_status;
            })
            ->addColumn('customer_type_name', fn ($data) => strtoupper((string) $data->customer_type))
            ->addColumn('order_kind', fn ($data) => $data->isPrimary() ? 'Primary' : 'Secondary')
            ->addColumn('executive_name', fn ($data) => $data->executive?->name ?? '-')
            ->addColumn('branch_name', fn ($data) => $data->executive?->branch?->branch_name ?? '-')
            ->addColumn('buyer_name', function ($data) {
                $data->resolveCustomerRelations();
                return $data->buyers->shop_name ?? $data->buyers->trade_name ?? $data->buyers->legal_name ?? '-';
            })
            ->addColumn('seller_name', function ($data) {
                $data->resolveCustomerRelations();
                return $data->sellers->shop_name ?? $data->sellers->trade_name ?? $data->sellers->legal_name ?? '-';
            })
            // Buyer and seller are resolved per row, so the search box needs its own lookup for their names
            ->filterColumn('buyer_name', fn ($query, $keyword) => $query->buyerNameLike($keyword))
            ->filterColumn('seller_name', fn ($query, $keyword) => $query->sellerNameLike($keyword))
            ->addColumn('action', function ($query) {
                $btn = '';
                $activebtn = '';
                $canChange = !$query->isViewOnlyForAuth();
                if ($canChange && auth()->user()->can(['order_edit'])) {
                    $btn = $btn . '<a href="' . url("orders/" . encrypt($query->id) . '/edit') . '" class="btn btn-info btn-just-icon btn-sm" title="' . trans('panel.global.show') . ' ' . trans('panel.order.title_singular') . '">
                                    <i class="material-icons">edit</i>
                                </a>';
                }
                if (auth()->user()->can(['order_show'])) {
                    $btn = $btn . '<a href="' . url("orders/" . encrypt($query->id)) . '" class="btn btn-theme btn-just-icon btn-sm" title="' . trans('panel.global.show') . ' ' . trans('panel.order.title_singular') . '">
                                    <i class="material-icons">visibility</i>
                                </a>';
                }
                if ($canChange && auth()->user()->can(['order_delete'])) {
                    $btn = $btn . ' <a href="" class="btn btn-danger btn-just-icon btn-sm delete" value="' . $query->id . '" title="' . trans('panel.global.delete') . ' ' . trans('panel.order.title_singular') . '">
                                <i class="material-icons">clear</i>
                              </a>';
                }
                if ($canChange && auth()->user()->can(['order_active'])) {
                    $active = ($query->active == 'Y') ? 'checked="" value="' . $query->active . '"' : 'value="' . $query->active . '"';
                    $activebtn = '<div class="togglebutton">
                                <label>
                                  <input type="checkbox"' . $active . ' id="' . $query->id . '" class="activeRecord">
                                  <span class="toggle"></span>
                                </label>
                              </div>';
                }
                return '<div class="btn-group btn-group-sm" role="group" aria-label="Small button group">
                                ' . $btn . '
                            </div>' . $activebtn;
            })
            ->rawColumns(['action', 'total_gst']);
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Order $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    // public function query(Order $model)
    // {
    //     $userids = getUsersReportingToAuth() ;

    //     return $model->with('sellers','buyers','statusname', 'createdbyname')->whereHas('buyers', function($query) use($userids){
    //                             if(!Auth::user()->hasRole('superadmin') && !Auth::user()->hasRole('Admin'))
    //                             {
    //                                 $query->whereIn('executive_id',$userids);
    //                             }
    //                         })->latest()->newQuery();
    // }

    public function query(Order $model)
    {
        $userids = getUsersReportingToAuth();

        $query = $model->with('sellers', 'buyers', 'statusname', 'createdbyname', 'executive.branch', 'orderdetails');

        if (auth()->user()->hasRole('Distributor')) {
            $query->viewableByDistributor((int) auth()->user()->customerid);
        } else {

            if (!Auth::user()->hasRole('superadmin') && !Auth::user()->hasRole('Admin') && !Auth::user()->hasRole('Sub_Admin') && !Auth::user()->hasRole('Sub billing')  && !Auth::user()->hasRole('Customer Dealer')) {
                $query->where(function ($subQuery) use ($userids) {
                    $subQuery->whereIn('executive_id', $userids)
                        ->orWhereIn('created_by', $userids);
                });
            }
        }
        $query->when(Order::requestedKind(), fn ($q, $kind) => $kind === 'primary' ? $q->primary() : $q->secondary());
        // $query->whereHas('buyers', function ($query) {
        //     if (request()->has('customer_type_id') && request()->get('customer_type_id') != '') {
        //         $query->where('customertype', request()->get('customer_type_id'));
        //     }
        // });


        if (request()->get('pending_status') != '' && request()->get('pending_status') != NULL) {
            $status = match ((string) request()->get('pending_status')) {
                '0' => 'pending',
                '2' => 'partial',
                '1' => 'dispatched',
                default => '',
            };
            $query->dispatchStatus($status);
        }
        if (request()->get('startdate')) {
            $query->where('order_date', '>=', request()->get('startdate'));
        }
        if (request()->get('enddate')) {
            $query->where('order_date', '<=', request()->get('enddate'));
        }
        if (request()->get('dividion_id')) {
            $query->where('product_cat_id', request()->get('dividion_id'));
        }
        if (request()->get('user_id')) {
            $query->where('executive_id', request()->get('user_id'));
        }
        if (auth()->user()->hasRole('Customer Dealer')) {
            $parent_id = auth()->user()->customerid;
            $query->where('seller_id', $parent_id);
            // $customer_idss = ParentDetail::where('parent_id', $parent_id)->pluck('customer_id');
            // if (!empty($customer_idss)) {
            //     $query->whereIn('buyer_id', $customer_idss);
            // }
        }

        // $query->newQuery();


        // dd($query->toSql());

        // Apply filters
        if (request()->has('retailers_id') && request()->get('retailers_id') != '') {
            $query->where('buyer_id', request()->get('retailers_id'));
        }

        if (request()->has('retailers_id') && request()->get('retailers_id') != '') {
            $query->where('buyer_id', request()->get('retailers_id'));
        }

        if (request()->get('distributor_id') != '' && request()->get('distributor_id') != null) {
            $query->where('seller_id', request()->get('distributor_id'));
        }

        if (request()->filled('customer_type_id')) {
            $customerType = strtoupper((string) request()->get('customer_type_id'));

            if ($customerType === 'DISTRIBUTOR') {
                $query->whereIn('order_type', ['MASTER_DISTRIBUTER', 'MASTER_DISTRIBUTOR']);
            } else {
                $query->whereHas('buyers', function ($buyerQuery) use ($customerType) {
                    $buyerQuery->where('type', $customerType);
                });
            }
        }

        // return $query->with([
        //     'executive.getbranch',
        //     'buyers',
        //     'sellers',
        //     'statusname',
        //     'createdbyname'
        // ]);
        return $query;
    }


    /**
     * Optional method if you want to use html builder.
     *
     * @return \Yajra\DataTables\Html\Builder
     */
    public function html()
    {
        return $this->builder()
            ->setTableId('order-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
            ->orderBy(1)
            ->buttons(
                Button::make('create'),
                Button::make('export'),
                Button::make('print'),
                Button::make('reset'),
                Button::make('reload')
            );
    }

    /**
     * Get columns.
     *
     * @return array
     */
    protected function getColumns()
    {
        return [
            Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->addClass('text-center'),
            Column::make('id'),
            Column::make('add your columns'),
            Column::make('created_at'),
            Column::make('updated_at'),
        ];
    }
}
