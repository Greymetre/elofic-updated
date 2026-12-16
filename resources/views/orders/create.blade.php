<x-app-layout>
    @php
    $listUrl = url('orders') . ($orderTab ? '?order_for=' . $orderTab : '');
    $selectedType = old('type', count($customer_types) === 1 ? $customer_types[0] : '');
    $selectedEmployee = old('executive_id', $users->count() === 1 ? $users->first()->id : '');
    // Distributor login, primary order: customer is always the distributor itself
    $forSelf = $orderTab === 'primary' && $ownDistributor;
    $billingAddress = $forSelf ? collect($ownDistributor['addresses'])->firstWhere('billing', true) : null;
    $shipTo = old('ship_to', count($shippingOptions) === 1 ? array_key_first($shippingOptions) : '');
    @endphp
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header card-header-icon card-header-theme">
                    <div class="card-icon">
                        <i class="material-icons">add_shopping_cart</i>
                    </div>
                    <h4 class="card-title">
                        {{ trans('panel.global.create') }} {{ $orderTab ? ucfirst($orderTab) . ' ' : '' }}{{ trans('panel.order.title_singular') }}
                        @if(auth()->user()->can(['order_access']))
                        <span class="pull-right">
                            <a href="{{ $listUrl }}" class="btn btn-info"><i class="material-icons">arrow_back</i>
                                {{ trans('panel.order.title_singular') }} {{ trans('panel.global.list') }}</a>
                        </span>
                        @endif
                    </h4>
                </div>

                <div class="card-body">
                    @if($errors->any())
                    <div class="alert alert-danger">
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <i class="material-icons">close</i>
                        </button>
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form method="POST" action="{{ route('orders.store') }}" id="storeOrderData18" class="of-form">
                        @csrf

                        <section class="of-section">
                            <h5 class="of-heading">Order details</h5>
                            <div class="of-grid {{ $forSelf ? 'of-grid-4' : '' }}">
                                @if($forSelf)
                                <div class="of-field">
                                    <span class="of-label">Customer</span>
                                    <div class="of-readonly">{{ $ownDistributor['text'] }}</div>
                                    <input type="hidden" name="buyer_id" value="{{ $ownDistributor['id'] }}">
                                </div>
                                <div class="of-field">
                                    <span class="of-label">Customer type</span>
                                    <div class="of-readonly">Distributor</div>
                                    <input type="hidden" name="type" value="DISTRIBUTOR">
                                </div>
                                @endif
                                <div class="of-field">
                                    <label for="order_date">{{ trans('panel.order.order_date') }}</label>
                                    <input type="text" name="order_date" id="order_date" class="form-control datepicker"
                                        value="{{ old('order_date', date('Y-m-d')) }}" autocomplete="off" readonly>
                                </div>
                                <div class="of-field">
                                    <label for="executive_id">Employee <b>*</b></label>
                                    <select class="select2" name="executive_id" id="executive_id" required>
                                        <option value="">Select employee</option>
                                        @foreach($users as $employee)
                                        <option value="{{ $employee->id }}" {{ $selectedEmployee == $employee->id ? 'selected' : '' }}>{{ $employee->name }}</option>
                                        @endforeach
                                    </select>
                                    @if($ownDistributor && $users->isEmpty())
                                    <small class="of-warn">No employee is assigned to you yet. Please ask the company to assign one.</small>
                                    @endif
                                </div>
                                @if(!$forSelf)
                                <div class="of-field">
                                    <label for="type">Customer type <b>*</b></label>
                                    <select class="select2" name="type" id="type" required>
                                        @if(count($customer_types) > 1)
                                        <option value="">Select customer type</option>
                                        @endif
                                        @foreach($customer_types as $customer_type)
                                        <option value="{{ $customer_type }}" {{ $selectedType === $customer_type ? 'selected' : '' }}>{{ ucfirst(strtolower($customer_type)) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif
                            </div>
                        </section>

                        @if($forSelf)
                        <section class="of-section">
                            <h5 class="of-heading">Address</h5>
                            <div class="of-delivery">
                                <div>
                                    <span class="of-label">Billing address</span>
                                    <div class="of-address {{ $billingAddress ? '' : 'of-address-none' }}">
                                        <i class="material-icons">receipt_long</i>
                                        <span>{{ $billingAddress['text'] ?? 'No address saved' }}</span>
                                    </div>
                                </div>
                                <div role="radiogroup" aria-labelledby="ship_to_label">
                                    <span class="of-label" id="ship_to_label">Ship to @if($shippingOptions)<b>*</b>@endif</span>
                                    <div class="of-ship">
                                        @forelse($shippingOptions as $key => $address)
                                        <label class="of-ship-option">
                                            <input type="radio" name="ship_to" value="{{ $key }}" required {{ $shipTo === $key ? 'checked' : '' }}>
                                            <span><b>{{ $address['label'] }}</b>{{ $address['text'] }}</span>
                                        </label>
                                        @empty
                                        <div class="of-address of-address-none">No address saved. Please ask the company to add one.</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </section>
                        @else
                        <section class="of-section">
                            <h5 class="of-heading">Customer</h5>
                            <div class="of-grid of-grid-2">
                                <div class="of-field" id="de_dis">
                                    <label for="buyer_id">Customer <b>*</b></label>
                                    <select name="buyer_id" id="buyer_id" required>
                                        <option value=""></option>
                                    </select>
                                    <div class="of-addresses" id="buyer_addresses"></div>
                                </div>
                                <div class="of-field" id="seller_div" style="display:none;">
                                    <label for="seller_id">Parent (seller) <b>*</b></label>
                                    <select name="seller_id" id="seller_id">
                                        <option value=""></option>
                                    </select>
                                    <div class="of-addresses" id="seller_addresses"></div>
                                </div>
                            </div>
                        </section>
                        @endif

                        <section class="of-section">
                            <h5 class="of-heading">Products</h5>
                            <div class="table-responsive">
                                <table class="table of-items {{ $orderInBoxes ? 'of-boxes' : '' }}" id="tab_logic">
                                    <thead>
                                        <tr>
                                            <th class="of-c-no">#</th>
                                            <th>Product</th>
                                            <th class="of-c-segment">Segment</th>
                                            @if($orderInBoxes)
                                            <th class="of-c-count of-num">Box</th>
                                            <th class="of-c-pack of-num">Pcs / box</th>
                                            @endif
                                            <th class="{{ $orderInBoxes ? 'of-c-pack' : 'of-c-count' }} of-num">Quantity</th>
                                            <th class="of-c-price of-num">MRP</th>
                                            <th class="of-c-amount of-num">Amount</th>
                                            <th class="of-c-remove"></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <button type="button" class="of-add add-rows"><i class="material-icons">add</i> Add product</button>
                        </section>

                        <section class="of-section of-end">
                            <div class="of-field of-remark">
                                <label for="order_remark">Order remark</label>
                                <textarea name="order_remark" id="order_remark" class="form-control" rows="3" maxlength="1000"
                                    placeholder="Optional">{{ old('order_remark') }}</textarea>
                            </div>
                            <div class="of-total">
                                @if($orderInBoxes)
                                <div><span>Total boxes</span><span id="of_total_box">0</span></div>
                                @endif
                                <div><span>Total quantity</span><span id="of_total_qty">0</span></div>
                                <div class="of-grand"><span>{{ trans('panel.order.grand_total') }}</span><span id="of_grand_total">₹0.00</span></div>
                                <input type="hidden" id="grandtotal" name="grand_total" value="0.00">
                            </div>
                        </section>

                        <div class="of-actions">
                            <a href="{{ $listUrl }}" class="btn of-cancel">Cancel</a>
                            <button type="submit" class="btn btn-theme" id="of_submit">Submit Order</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <template id="of_row">
        <tr>
            <td class="of-c-no row-number"></td>
            <td>
                <select data-field="product_id" class="product" aria-label="Product" required>
                    <option value=""></option>
                </select>
            </td>
            <td>
                <select data-field="subcategory_id" class="subcategory-select" aria-label="Segment">
                    <option value=""></option>
                    @foreach($subcategories as $sub)
                    <option value="{{ $sub->id }}">{{ $sub->subcategory_name }}</option>
                    @endforeach
                </select>
            </td>
            @if($orderInBoxes)
            <td>
                <input type="number" class="form-control count" min="1" step="1" placeholder="0" aria-label="Box" required>
                <small class="of-pieces" hidden>Enter pieces</small>
            </td>
            <td class="of-num pack">—</td>
            <td class="of-num"><span class="quantity-text">—</span><input type="hidden" data-field="quantity" class="quantity"></td>
            @else
            <td><input type="number" data-field="quantity" class="form-control count quantity" min="1" step="1" placeholder="0" aria-label="Quantity" required></td>
            @endif
            <td class="of-num"><span class="price-text">—</span><input type="hidden" data-field="mrp" class="price"></td>
            <td class="of-num of-amount"><span class="total-text">—</span><input type="hidden" data-field="line_total" class="total"></td>
            <td class="of-c-remove">
                <button type="button" class="of-remove remove-rows" title="Remove product" aria-label="Remove product"><i
                        class="material-icons">delete_outline</i></button>
            </td>
        </tr>
    </template>

    <script>
    $(function() {
        var inBoxes = @json($orderInBoxes); // quantity (pieces) = boxes x pieces per box

        function money(value) {
            return '₹' + value.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        @if(!$forSelf)
        /* ---------- customer and parent ---------- */
        var ownDistributor = @json($ownDistributor); // set only for a Distributor login
        var customerUrl = "{{ route('getCustomerDataSelect') }}";

        function showAddresses(target, addresses) {
            var $box = $(target).empty();
            if (!addresses) return;
            if (!addresses.length) {
                $('<div class="of-address of-address-none">').text('No address saved').appendTo($box);
                return;
            }
            $.each(addresses, function(i, address) {
                $('<div class="of-address">')
                    .append('<i class="material-icons">location_on</i>')
                    .append($('<div>').append($('<b>').text(address.label)).append($('<span>').text(address.text)))
                    .appendTo($box);
            });
        }

        function customerSelect(select, addressBox, placeholder, typeOf) {
            $(select).select2({
                width: '100%',
                placeholder: placeholder,
                allowClear: true,
                ajax: {
                    url: customerUrl,
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return { term: params.term || '', type: typeOf(), page: params.page || 1 };
                    }
                }
            }).on('select2:select', function(e) {
                showAddresses(addressBox, e.params.data.addresses || []);
            }).on('select2:unselect', function() {
                showAddresses(addressBox, null);
            });
        }

        function choose(select, addressBox, id, party) {
            $(select).append(new Option(party.text, id, true, true)).trigger('change');
            showAddresses(addressBox, party.addresses);
        }

        function parentType() { return $('#type').val() === 'RETAILER' ? 'DISTRIBUTOR' : 'PARENT'; }

        customerSelect('#buyer_id', '#buyer_addresses', 'Select customer', function() { return $('#type').val(); });
        customerSelect('#seller_id', '#seller_addresses', 'Select parent', parentType);

        $('#type').on('change', function() {
            var type = $(this).val();
            var hasParent = type !== '' && type !== 'DISTRIBUTOR';

            $('#buyer_id, #seller_id').find('option[value!=""]').remove();
            $('#buyer_id, #seller_id').val(null).trigger('change');
            showAddresses('#buyer_addresses', null);
            showAddresses('#seller_addresses', null);

            $('#buyer_id').prop('disabled', type === '');
            $('#seller_div').toggle(hasParent);
            $('#seller_id').prop('required', hasParent);

            if (!ownDistributor) return;
            if (type === 'DISTRIBUTOR') {
                choose('#buyer_id', '#buyer_addresses', ownDistributor.id, ownDistributor);
            } else if (hasParent) {
                // A mechanic / garage / workshop may also buy from a retailer, so its parent ids carry the party type
                var id = type === 'RETAILER' ? ownDistributor.id : 'DISTRIBUTOR:' + ownDistributor.id;
                choose('#seller_id', '#seller_addresses', id, ownDistributor);
            }
        }).trigger('change');
        @endif

        /* ---------- products ---------- */
        var nextRow = 0;

        function productResult(product) {
            if (!product.id) return product.text; // "Searching…"
            var details = [product.code, product.segment, product.pack_size ? product.pack_size + ' pcs / box' : '', money(product.price)];
            return $('<div class="of-result">')
                .append($('<b>').text(product.name))
                .append($('<small>').text(details.filter(Boolean).join('  •  ')));
        }

        function addRow() {
            var $row = $(document.getElementById('of_row').content.firstElementChild.cloneNode(true));
            var $product = $row.find('.product'), $segment = $row.find('.subcategory-select');
            var filter = ''; // segment chosen by hand; one filled in from the product does not limit the search
            var picked = false;

            $row.find('[data-field]').each(function() {
                this.name = 'orderdetail[' + nextRow + '][' + this.getAttribute('data-field') + ']';
            });
            nextRow++;
            $('#tab_logic tbody').append($row);

            $segment.select2({ width: '100%', placeholder: 'Select segment', allowClear: true });
            $product.select2({
                width: '100%',
                placeholder: 'Search product by name or code',
                allowClear: true,
                ajax: {
                    url: "{{ route('searchProducts') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return { term: params.term || '', page: params.page || 1, subcategory_id: filter };
                    }
                },
                templateResult: productResult
            });

            function showSegment(id, name) {
                id = id ? String(id) : '';
                if (id && !$segment.find('option').filter(function() { return this.value === id; }).length) {
                    $segment.append(new Option(name, id)); // segment that is no longer active
                }
                $segment.val(id).trigger('change.select2'); // only refreshes the box, not the handler below
            }

            $product.on('change', function() {
                var product = this.value ? $product.select2('data')[0] : null;
                $row.data('product', product);
                if (product) showSegment(product.subcategory_id, product.segment);
                else showSegment(filter);
                picked = !!product;
                calc();
            }).on('select2:close', function() {
                if (!picked) return;
                picked = false;
                setTimeout(function() { $row.find('.count').trigger('focus'); }, 0);
            });

            $segment.on('change', function() {
                var product = $row.data('product');
                filter = this.value || '';
                if (product && String(product.subcategory_id || '') !== filter) $product.val(null).trigger('change');
            });

            calc();
        }

        function calc() {
            var grand = 0, quantity = 0, boxes = 0;
            $('#tab_logic tbody tr').each(function(index) {
                var $row = $(this), product = $row.data('product');
                var count = parseFloat($row.find('.count').val()) || 0, qty = count;
                if (inBoxes) {
                    var pack = product ? product.pack_size : 0;
                    qty = product ? count * (pack || 1) : 0; // no pack size in SAP: the count is taken as pieces
                    $row.find('.pack').text(pack || '—');
                    $row.find('.of-pieces').prop('hidden', !product || pack > 0);
                    $row.find('.quantity').val(qty || '');
                    $row.find('.quantity-text').text(qty ? qty.toLocaleString('en-IN') : '—');
                    if (pack) boxes += count;
                }
                var price = product ? product.price : 0, total = qty * price;
                $row.find('.row-number').text(index + 1);
                $row.find('.price').val(price.toFixed(2));
                $row.find('.price-text').text(product ? money(price) : '—');
                $row.find('.total').val(total.toFixed(2));
                $row.find('.total-text').text(product && qty ? money(total) : '—');
                quantity += qty;
                grand += total;
            });
            $('#of_total_box').text(boxes.toLocaleString('en-IN'));
            $('#of_total_qty').text(quantity.toLocaleString('en-IN'));
            $('#of_grand_total').text(money(grand));
            $('#grandtotal').val(grand.toFixed(2));
        }

        $('#tab_logic').on('input change', '.count', calc)
            .on('click', '.remove-rows', function() {
                $(this).closest('tr').remove();
                // an order needs at least one product: removing the last one leaves an empty row
                if ($('#tab_logic tbody tr').length) calc(); else addRow();
            });

        // Look of every open dropdown on this form (it is drawn outside the form)
        $('#storeOrderData18').on('select2:open', 'select', function() {
            var $drop = $(this).data('select2').$dropdown.find('.select2-dropdown').addClass('of-drop');
            $drop.find('.select2-search__field').attr('placeholder', $(this).hasClass('product') ? 'Type product name or code' : 'Search');
        });

        $('.add-rows').on('click', addRow);
        addRow();

        // The browser has already checked the required fields here; stop a second click from saving twice
        $('#storeOrderData18').on('submit', function() {
            $('#of_submit').prop('disabled', true).text('Saving...');
        });
        $(window).on('pageshow', function() {
            $('#of_submit').prop('disabled', false).text('Submit Order');
        });
    });
    </script>
</x-app-layout>
