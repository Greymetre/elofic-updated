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
                                            <th>#</th>
                                            <th>Segment</th>
                                            <th>Product</th>
                                            @if($orderInBoxes)
                                            <th class="of-num">Box</th>
                                            <th class="of-num">Pcs / box</th>
                                            <th class="of-num">Quantity</th>
                                            @else
                                            <th class="of-num">Quantity</th>
                                            @endif
                                            <th class="of-num">MRP</th>
                                            <th class="of-num">Amount</th>
                                            <th></th>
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
            <td class="row-number"></td>
            <td>
                <select data-field="subcategory_id" class="subcategory-select">
                    <option value="">Select segment</option>
                    @foreach($subcategories as $sub)
                    <option value="{{ $sub->id }}">{{ $sub->subcategory_name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <select data-field="product_id" class="product" required>
                    <option value="">Select segment first</option>
                </select>
            </td>
            @if($orderInBoxes)
            <td>
                <input type="number" class="form-control box" min="1" step="1" aria-label="Box" required>
                <small class="of-pieces" hidden>Enter pieces</small>
            </td>
            <td class="of-num pack">—</td>
            <td><input type="number" data-field="quantity" class="form-control quantity" placeholder="—" readonly tabindex="-1"></td>
            @else
            <td><input type="number" data-field="quantity" class="form-control quantity" min="1" step="1" required></td>
            @endif
            <td><input type="number" data-field="mrp" class="form-control price" placeholder="—" readonly tabindex="-1"></td>
            <td><input type="number" data-field="line_total" class="form-control total" readonly tabindex="-1"></td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-just-icon btn-sm remove-rows" title="Remove"><i
                        class="material-icons">close</i></button>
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

        function addRow() {
            var $row = $(document.getElementById('of_row').content.firstElementChild.cloneNode(true));
            $row.find('[data-field]').each(function() {
                this.name = 'orderdetail[' + nextRow + '][' + this.getAttribute('data-field') + ']';
            });
            nextRow++;
            $('#tab_logic tbody').append($row);
            $row.find('select').select2({ width: '100%' });
            calc();
        }

        function calc() {
            var grand = 0, quantity = 0, boxes = 0;
            var $rows = $('#tab_logic tbody tr');
            $rows.each(function(index) {
                if (inBoxes) {
                    var $product = $(this).find('.product');
                    var pack = parseInt($product.find('option:selected').attr('data-pack'), 10) || 0;
                    var count = parseFloat($(this).find('.box').val()) || 0;
                    var noPack = $product.val() !== '' && !pack; // no pack size in SAP: the count is taken as pieces
                    $(this).find('.pack').text(pack || '—');
                    $(this).find('.of-pieces').prop('hidden', !noPack);
                    $(this).find('.quantity').val(count && $product.val() ? count * (pack || 1) : '');
                    if (pack) boxes += count;
                }
                var qty = parseFloat($(this).find('.quantity').val()) || 0;
                var total = qty * (parseFloat($(this).find('.price').val()) || 0);
                $(this).find('.row-number').text(index + 1);
                $(this).find('.total').val(total.toFixed(2));
                quantity += qty;
                grand += total;
            });
            $('#of_total_box').text(boxes.toLocaleString('en-IN'));
            $('#of_total_qty').text(quantity.toLocaleString('en-IN'));
            $('#of_grand_total').text(money(grand));
            $('#grandtotal').val(grand.toFixed(2));
        }

        function setProducts($product, label, products) {
            $product.empty().append(new Option(label, ''));
            $.each(products || [], function(i, p) {
                var option = new Option(p.product_name + (p.product_code ? ' (' + p.product_code + ')' : ''), p.id);
                option.setAttribute('data-price', p.price || 0);
                option.setAttribute('data-pack', p.pack_size || 0);
                $product.append(option);
            });
            $product.trigger('change');
        }

        $('#tab_logic').on('input change', '.box, .quantity', calc)
            .on('change', '.product', function() {
                $(this).closest('tr').find('.price').val(Number($(this).find('option:selected').attr('data-price') || 0).toFixed(2));
                calc();
            })
            .on('change', '.subcategory-select', function() {
                var select = this, segment = this.value;
                var $product = $(this).closest('tr').find('.product');
                if (!segment) { setProducts($product, 'Select segment first'); return; }
                setProducts($product, 'Loading...');
                $.get("{{ route('getProductsBySubcategory') }}", { subcategory_id: segment })
                    .done(function(res) {
                        if (select.value !== segment) return; // segment changed again meanwhile
                        var products = res.products || [];
                        setProducts($product, products.length ? 'Select product' : 'No products in this segment', products);
                    })
                    .fail(function() { setProducts($product, 'Could not load products'); });
            })
            .on('click', '.remove-rows', function() {
                $(this).closest('tr').remove();
                calc();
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
