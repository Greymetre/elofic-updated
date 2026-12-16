<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Models\Product;
use App\Models\SecondaryCustomer;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\Response;
use Gate;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $type = strtoupper((string) $this->input('type'));
        $type = $type === 'DISTRIBUTER' ? 'DISTRIBUTOR' : $type;
        $sellerId = $this->input('seller_id');
        $sellerType = strtoupper((string) $this->input('seller_type'));

        if (is_string($sellerId) && str_contains($sellerId, ':')) {
            [$sellerType, $sellerId] = array_pad(explode(':', $sellerId, 2), 2, null);
        }

        if ($type === 'RETAILER') {
            $sellerType = 'DISTRIBUTOR';
        }

        $this->merge([
            'type' => $type,
            'seller_id' => $sellerId,
            'seller_type' => $sellerType ?: null,
        ]);
    }

    public function authorize()
    {
        abort_if(Gate::denies($this->isMethod('POST') ? 'order_create' : 'order_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        return true;
    }

    /** Distributor login: itself / its own customers as parties, and an employee assigned to it. */
    public function withValidator($validator): void
    {
        if (!isDistributorUser()) {
            return;
        }

        $validator->after(function ($validator) {
            $own = (int) auth()->user()->customerid;
            $order = $this->route('order') ? Order::find(decrypt($this->route('order'))) : null;
            // Editing an older order must not fail on a value that is not being changed
            $kept = fn ($field) => $order && (string) $order->{$field} === (string) $this->input($field);
            $isOwnCustomer = fn ($id) => SecondaryCustomer::whereKey($id)->visibleToAuth()->exists();
            $primary = $this->input('type') === 'DISTRIBUTOR';

            $buyerOk = $primary
                ? (int) $this->input('buyer_id') === $own
                : $kept('buyer_id') || $isOwnCustomer($this->input('buyer_id'));
            if (!$buyerOk) {
                $validator->errors()->add('buyer_id', 'Select a customer from your own list.');
            }

            $sellerOk = $primary || $kept('seller_id') || ($this->input('seller_type') === 'RETAILER'
                ? $isOwnCustomer($this->input('seller_id'))
                : (int) $this->input('seller_id') === $own);
            if (!$sellerOk) {
                $validator->errors()->add('seller_id', 'Select yourself or one of your retailers as parent.');
            }

            $employees = authDistributor()?->assignedEmployees() ?? collect();
            if (!$kept('executive_id') && !$employees->contains('id', (int) $this->input('executive_id'))) {
                $validator->errors()->add('executive_id', 'Select an employee assigned to you.');
            }

            // A new primary order is entered in boxes, so its quantity (pieces) must be full boxes
            if ($primary && $this->isMethod('POST')) {
                $shippingOptions = authDistributor()?->shippingOptions() ?? [];
                $shipTo = $this->input('ship_to');
                if ($shippingOptions && (!is_string($shipTo) || !isset($shippingOptions[$shipTo]))) {
                    $validator->errors()->add('ship_to', 'Select the address this order should be shipped to.');
                }

                $rows = collect($this->input('orderdetail'));
                $products = Product::whereIn('id', $rows->pluck('product_id')->filter())->get()->keyBy('id');
                foreach ($rows as $key => $row) {
                    $product = $products->get($row['product_id'] ?? null);
                    $quantity = (float) ($row['quantity'] ?? 0);
                    $pack = $product?->packSize() ?: 1;
                    if ($quantity <= 0 || fmod($quantity, $pack) != 0) {
                        $validator->errors()->add("orderdetail.$key.quantity", $product
                            ? "{$product->product_name}: quantity must be in full boxes of {$pack}."
                            : 'Select a product and the number of boxes in every row.');
                    }
                }
            }
        });
    }

    public function rules()
    {
        $type = strtoupper((string) $this->input('type'));
        $type = $type === 'DISTRIBUTER' ? 'DISTRIBUTOR' : $type;

        $buyerRules = $type === 'DISTRIBUTOR'
            ? ['required', 'integer', 'exists:master_distributors,id']
            : [
                'required',
                'integer',
                Rule::exists('secondary_customers', 'id')->where(fn ($query) => $query
                    ->where('type', $type)
                    ->where(function ($activeQuery) {
                        $activeQuery->where('active', 'Y')->orWhere('status', 'Active');
                    })),
            ];

        $sellerRules = $type === 'DISTRIBUTOR'
            ? ['nullable']
            : ['required', 'integer'];

        if ($type === 'RETAILER') {
            $sellerRules[] = 'exists:master_distributors,id';
        } elseif ($type !== 'DISTRIBUTOR') {
            $sellerRules[] = function ($attribute, $value, $fail) {
                $valid = $this->input('seller_type') === 'DISTRIBUTOR'
                    ? \App\Models\MasterDistributor::whereKey($value)->where('business_status', 'Active')->exists()
                    : ($this->input('seller_type') === 'RETAILER'
                        && \App\Models\SecondaryCustomer::whereKey($value)->where('type', 'RETAILER')->where('active', 'Y')->exists());

                if (!$valid) {
                    $fail('The selected parent must be an active Retailer or Distributor.');
                }
            };
        }

        $customerRules = [
            'ship_to' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['RETAILER', 'WORKSHOP', 'MECHANIC', 'GARAGE', 'DISTRIBUTOR'])],
            'buyer_id' => $buyerRules,
            'seller_id' => $sellerRules,
            'seller_type' => $type === 'DISTRIBUTOR'
                ? ['nullable']
                : ['required', Rule::in($type === 'RETAILER' ? ['DISTRIBUTOR'] : ['DISTRIBUTOR', 'RETAILER'])],
            'executive_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('customerid')],
            'order_remark' => ['nullable', 'string', 'max:1000'],
            'orderdetail.*.subcategory_id' => [
                'nullable',
                'integer',
                Rule::exists('subcategories', 'id')->where(fn ($query) => $query->where('active', 'Y')),
            ],
        ];

        $rules = [];
        switch($this) {
            case !empty($this->id) :
                $rules = [
                    // 'buyer_id'      => 'nullable|numeric|exists:customers,id',
                    // 'seller_id'     => 'nullable|numeric|exists:customers,id',
                    'total_qty'     => 'nullable|numeric',
                    'shipped_qty'   => 'nullable|numeric',
                    'orderno'       => 'nullable|min:2|max:100|string|regex:/[a-zA-Z0-9\s]+/',
                    'order_date'    => 'nullable|date_format:Y-m-d',
                    'completed_date'=> 'nullable|date_format:Y-m-d',
                    'total_gst'     => 'nullable|numeric',
                    'total_discount'=> 'nullable|numeric',
                    'extra_discount'=> 'nullable|numeric',
                    'extra_discount_amount' => 'nullable|numeric',
                    'sub_total'     => 'nullable|numeric',
                    'grand_total'   => 'nullable|numeric',
                    'created_by'    => 'nullable|numeric|exists:users,id',
                    'status_id'     => 'nullable|numeric|exists:statuses,id',
                ];
                break;
            default :
                $rules = [
                    // 'buyer_id'      => 'nullable|numeric|exists:customers,id',
                    // 'seller_id'     => 'nullable|numeric|exists:customers,id',
                    'total_qty'     => 'nullable|numeric',
                    'shipped_qty'   => 'nullable|numeric',
                    'orderno'       => 'nullable|min:2|max:100|string|regex:/[a-zA-Z0-9\s]+/',
                    'order_date'    => 'nullable|date_format:Y-m-d',
                    'completed_date'=> 'nullable|date_format:Y-m-d',
                    'total_gst'     => 'nullable|numeric',
                    'total_discount'=> 'nullable|numeric',
                    'extra_discount'=> 'nullable|numeric',
                    'extra_discount_amount' => 'nullable|numeric',
                    'sub_total'     => 'nullable|numeric',
                    'grand_total'   => 'nullable|numeric',
                    'created_by'    => 'nullable|numeric|exists:users,id',
                    'status_id'     => 'nullable|numeric|exists:statuses,id',
                ];
                break;
        }
        return array_merge($rules, $customerRules);
    }
}
