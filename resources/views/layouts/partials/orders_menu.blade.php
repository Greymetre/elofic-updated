            @if(auth()->user()->can('order_access'))
            <li
                class="nav-link {{ request()->is('orders*') || request()->is('orderschemes*') || request()->is('sales') ? 'active' : '' }}">
                <a class="collapsed hoveradd" data-toggle="collapse" href="#orderMenu" aria-expanded="false">
                    <i class="material-icons icon">star</i>
                    <span>{!! trans('panel.sidemenu.orders') !!} Management</span>
                    <div class="d-none mobile_hide"> {!! trans('panel.sidemenu.orders') !!} Management</div>
                </a>
                <div class="collapse" id="orderMenu" style="">
                    <ul class="navd">
                        @if(auth()->user()->can('order_access'))
                        <li class="nav-link-btn {{ request()->is('orders*') ? 'active' : '' }}">
                            <a class="hoveradd2" href="{{ url('orders') }}">
                                <i class="material-icons icon">shopping_bag</i>
                                <span>{!! trans('panel.sidemenu.orders') !!}</span>
                                <div class="d-none mobile_hide"> {!! trans('panel.sidemenu.orders') !!}</div>
                            </a>
                        </li>
                        @endif
                        @if(auth()->user()->can('orderscheme'))
                        <!-- <li class="nav-link-btn {{ request()->is('orderschemes*') ? 'active' : '' }}">
                            <a class="hoveradd2" href="{{ url('orderschemes') }}">
                                <i class="material-icons icon">flaky</i>
                                <span>Order Schemes</span>
                                <div class="d-none mobile_hide"> Order Schemes</div>
                            </a>
                        </li> -->
                        @endif
                        @if(auth()->user()->can('sale_access'))
                        <li class="nav-link-btn {{ request()->is('sales') ? 'active' : '' }}">
                            <a class="hoveradd2" href="{{ url('sales') }}">
                                <i class="material-icons icon">shopping_cart</i>
                                <span>{!! trans('panel.sidemenu.order_dispatch') !!}</span>
                                <div class="d-none mobile_hide"> {!! trans('panel.sidemenu.order_dispatch') !!}
                                </div>
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>
            </li>
            @endif
