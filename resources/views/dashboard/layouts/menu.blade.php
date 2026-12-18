@auth
<div class="menu menu-column menu-title-gray-800 menu-state-title-primary menu-state-icon-primary menu-state-bullet-primary menu-arrow-gray-500"

    id="#kt_aside_menu" data-kt-menu="true" data-kt-menu-expand="false">

    <div data-kt-menu-trigger="click" class="menu-item here show menu-accordion">

        <div class=" menu-active-bg">

            <div class="menu-item">

                <a class="menu-link {{ isActiveRoute('home') }}" href="{{route('home')}}">

                    <span class="menu-bullet">

                        <img src="{{ asset('images/logo.png') }}" style="width:25px;height:25px">

                    </span>

                    <span class="menu-title">

                        @lang('dashboard.home')

                    </span>

                </a>

            </div>

        </div>

    </div>



    <hr>



    @can('store.show')
        <div class="menu-item">
            <a class="menu-link py-3 {{ request()->routeIs('funcamp-catalog.*') ? 'active' : '' }}" href="{{ route('funcamp-catalog.index') }}">
                <span class="menu-icon">
                    <img src="{{ asset('images/funcamp-store-menu.png') }}" alt="" width="25" height="25">
                </span>
                <span class="menu-title">@lang('store_catalog.title')</span>
            </a>
        </div>
        @can('store.manage')
            <div class="menu-item">
                <a class="menu-link py-3 {{ request()->routeIs('store-access.settings*') ? 'active' : '' }}" href="{{ route('store-access.settings') }}">
                    <span class="menu-icon"><i class="fas fa-cog" aria-hidden="true"></i></span>
                    <span class="menu-title">@lang('store_access_settings.title')</span>
                </a>
            </div>
            <div class="menu-item">
                <a class="menu-link py-3 {{ request()->routeIs('store-fulfillment.settings*') ? 'active' : '' }}" href="{{ route('store-fulfillment.settings') }}">
                    <span class="menu-icon">
                        <img src="{{ asset('images/funcamp-whatsapp-settings-menu.png') }}" alt="" width="25" height="25">
                    </span>
                    <span class="menu-title">@lang('store_catalog.notification_settings')</span>
                </a>
            </div>
        @endcan
    @endcan
    @can('roles.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['roles.index', 'roles.create', 'roles.edit', 'permission-categories.index', 'permission-categories.create', 'permission-categories.edit', 'permissions.index', 'permissions.create', 'permissions.edit'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['roles.index', 'roles.create', 'roles.edit', 'permission-categories.index', 'permission-categories.create', 'permission-categories.edit', 'permissions.index', 'permissions.create', 'permissions.edit'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/roles.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.roles')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('roles.index') }}" class="menu-link py-3  {{ isActiveRoute('roles.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.roles')])</span>

                </a>

            </div>



            <!--end::Menu item-->





            @can('roles.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('roles.create')}}" class="menu-link py-3 {{ isActiveRoute('roles.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.role')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

            @can('permission-categories.index')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('permission-categories.index')}}" class="menu-link py-3 {{ isActiveRoute('permission-categories.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.permission_categories')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

            @can('permission-categories.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('permission-categories.create')}}" class="menu-link py-3 {{ isActiveRoute('permission-categories.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.permission_category')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

            @can('permissions.index')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('permissions.index')}}" class="menu-link py-3 {{ isActiveRoute('permissions.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.permissions')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

            @can('permissions.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('permissions.create')}}" class="menu-link py-3 {{ isActiveRoute('permissions.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.permission')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan


    @can('admins.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['admins.index', 'admins.create', 'admins.edit'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['admins.index', 'admins.create', 'admins.edit'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/admins.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.admins')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('admins.index') }}" class="menu-link py-3  {{ isActiveRoute('admins.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.admins')])</span>

                </a>

            </div>

            <!--end::Menu item-->



            @can('admins.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('admins.create')}}" class="menu-link py-3 {{ isActiveRoute('admins.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.admin')])</span>

                </a>

            </div>

            @endcan

            <!--end::Menu item-->

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan

    @if(isSuperAdmin() || Gate::allows('customers.index'))

    <!--begin::Menu item-->



    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['customers.index', 'customers.create', 'customers.edit','notices.index','notice-types.index'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#"

            class="menu-link py-3 {{areActiveRoutes(['customers.index', 'customers.create', 'customers.edit','notices.index','notice-types.index'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/customers.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.customers')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('customers.index') }}" class="menu-link py-3  {{ isActiveRoute('customers.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.customers')])</span>

                </a>

            </div>

            <!--end::Menu item-->



            @can('customers.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('customers.create')}}" class="menu-link py-3 {{ isActiveRoute('customers.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.customers')])</span>

                </a>

            </div>

            @endcan

            <!--end::Menu item-->

            @can('notices.index')

            <div class="menu-item">

                <a href="{{ route('notices.index') }}" class="menu-link py-3 {{ isActiveRoute('notices.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.notices')</span>

                </a>

            </div>

            @endcan

            @can('notice-types.index')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('notice-types.index') }}" class="menu-link py-3 {{ isActiveRoute('notice-types.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.notice_types')</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endif



    @can('surveys.create')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['surveys.create', 'surveys.answer', 'surveys.settings', 'surveys.results', 'surveys.statistics'])}}" data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['surveys.create', 'surveys.answer', 'surveys.results', 'surveys.settings', 'surveys.statistics'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/tasks.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.surveys')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            @can('surveys.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('surveys.create')}}" class="menu-link py-3 {{ isActiveRoute('surveys.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.create_survey')</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan



            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('surveys.results', 1)}}" class="menu-link py-3 {{ isActiveRoute('surveys.results') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.survey_results')</span>

                </a>

            </div>

            <!--end::Menu item-->



            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('surveys.statistics',1)}}" class="menu-link py-3 {{ isActiveRoute('surveys.statistics') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.survey_statistics')</span>

                </a>

            </div>

            <!--end::Menu item-->



            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('surveys.settings')}}" class="menu-link py-3 {{ isActiveRoute('surveys.settings') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.survey_settings')</span>

                </a>

            </div>

            <!--end::Menu item-->

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan

    @can('whatsapp-templates.index')
    <!--begin::Menu item-->
    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['whatsapp-templates.index', 'whatsapp-templates.create', 'dashboard.whatsapp-templates.edit', 'dashboard.whatsapp-templates.show'])}}"
        data-kt-menu-trigger="click">
        <!--begin::Menu link-->
        <a href="#" class="menu-link py-3 {{areActiveRoutes(['whatsapp-templates.index', 'whatsapp-templates.create', 'dashboard.whatsapp-templates.edit', 'dashboard.whatsapp-templates.show'])}}">
            <span class="menu-icon">
                <img src="{{ asset('images/whatsapp.png') }}" style="width:25px;height:25px">
            </span>
            <span class="menu-title">@lang('dashboard.whatsapp_templates')</span>
            <span class="menu-arrow"></span>
        </a>
        <!--end::Menu link-->

        <!--begin::Menu sub-->
        <div class="menu-sub menu-sub-accordion pt-3">
            <!--begin::Menu item-->
            <div class="menu-item">
                <a href="{{ route('whatsapp-templates.index') }}" class="menu-link py-3  {{ isActiveRoute('whatsapp-templates.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.whatsapp_templates')])</span>
                </a>
            </div>
            <!--end::Menu item-->

            @can('whatsapp-templates.create')
            <!--begin::Menu item-->
            <div class="menu-item">
                <a href="{{route('whatsapp-templates.create')}}" class="menu-link py-3 {{ isActiveRoute('whatsapp-templates.create') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.add_new_template')</span>
                </a>
            </div>
            <!--end::Menu item-->
            @endcan
        </div>
        <!--end::Menu sub-->
    </div>
    <!--end::Menu item-->
    @endcan

    @can('manual-whatsapp-sends.index')
    <!--begin::Menu item-->
    <div class="menu-item menu-sub-indention menu-accordion {{areActiveRoutes(['dashboard.manual-whatsapp-sends.index', 'dashboard.manual-whatsapp-sends.create', 'dashboard.manual-whatsapp-sends.show'])}}"
        data-kt-menu-trigger="click">
        <span class="menu-link">
            <span class="menu-icon">
                <img src="{{ asset('images/whatsapp.png') }}" style="width:25px;height:25px">
            </span>
            <span class="menu-title">@lang('dashboard.manual_whatsapp_sends')</span>
            <span class="menu-arrow"></span>
        </span>
        <!--begin::Menu sub-->
        <div class="menu-sub menu-sub-accordion">
            <!--begin::Menu item-->
            <div class="menu-item">
                <a href="{{route('dashboard.manual-whatsapp-sends.index')}}" class="menu-link py-3 {{ isActiveRoute('dashboard.manual-whatsapp-sends.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.manual_whatsapp_sends')])</span>
                </a>
            </div>
            <!--end::Menu item-->

            @can('manual-whatsapp-sends.create')
            <!--begin::Menu item-->
            <div class="menu-item">
                <a href="{{route('dashboard.manual-whatsapp-sends.create')}}" class="menu-link py-3 {{ isActiveRoute('dashboard.manual-whatsapp-sends.create') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.send_manual_message')</span>
                </a>
            </div>
            <!--end::Menu item-->
            @endcan
        </div>
        <!--end::Menu sub-->
    </div>
    <!--end::Menu item-->
    @endcan

    @can('stocks.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['stocks.index', 'stocks.show', 'stocks.create', 'stocks.edit', 'stock-quantities.show'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['stocks.index', 'stocks.create', 'stocks.edit'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/stocks.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.stocks')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('stocks.index') }}" class="menu-link py-3  {{ isActiveRoute('stocks.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.stocks')])</span>

                </a>

            </div>

            <!--end::Menu item-->



            @can('stocks.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('stocks.create')}}" class="menu-link py-3 {{ isActiveRoute('stocks.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.stocks')])</span>

                </a>

            </div>

            @endcan
            @can('stocks.item-issue-and-return.create')
            <!--end::Menu item-->
            <div class="menu-item">

                <a href="{{route('stocks.item-issue-and-return.create')}}" class="menu-link py-3 {{ isActiveRoute('stocks.item-issue-and-return.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.manual_item_withdrawal_and_return.heading')</span>

                </a>

            </div>
            @endcan
            @can('stocks.item-issue.index')
            <div class="menu-item">

                <a href="{{route('stocks.item-issue.index')}}" class="menu-link py-3 {{ isActiveRoute('stocks.item-issue.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span
                        class="menu-title">@lang('dashboard.manual_item_withdrawal_show')</span>
                </a>

            </div>
            @endcan
            @can('stocks.item-return.index')
            <div class="menu-item">

                <a href="{{route('stocks.item-return.index')}}" class="menu-link py-3 {{ isActiveRoute('stocks.item-return.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.manual_item_return_show')</span>

                </a>

            </div>
            @endcan
            @can('stocks.stockTaking.create')
            <div class="menu-item">

                <a href="{{route('stocks.stockTaking.create')}}" class="menu-link py-3 {{ isActiveRoute('stocks.stockTaking.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.stockTaking.title')</span>

                </a>

            </div>
            @endcan
            @can('stocks.stockTaking.index')
            <div class="menu-item">

                <a href="{{route('stocks.stockTaking.index')}}" class="menu-link py-3 {{ isActiveRoute('stocks.stockTaking.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.item_status_report_title')</span>

                </a>

            </div>
            @endcan
        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan

    @if(canAccessFresh('addons.index'))
    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['addons.index', 'addons.show', 'addons.create', 'addons.edit', 'stock-quantities.show'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['addons.index', 'addons.create', 'addons.edit'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/addons.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.addons')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('addons.index') }}" class="menu-link py-3  {{ isActiveRoute('addons.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.addons')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @if(canAccessFresh('addons.create'))
            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('addons.create')}}" class="menu-link py-3 {{ isActiveRoute('addons.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.addons')])</span>

                </a>

            </div>
            @endif
            <!--end::Menu item-->

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->
    @endif

    @if(Gate::allows('services.index') || Gate::allows('camp-types.index'))

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['services.index', 'services.create', 'services.edit'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['services.index', 'services.create', 'services.edit'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/services.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.services')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('services.index') }}" class="menu-link py-3  {{ isActiveRoute('services.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.services')])</span>

                </a>

            </div>

            <!--end::Menu item-->



            @if(Gate::allows('services.create') || Gate::allows('camp-types.create'))

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('services.create')}}" class="menu-link py-3 {{ isActiveRoute('services.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.service')])</span>

                </a>

            </div>

            @endif

            <!--end::Menu item-->

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endif

    @can('bookings.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['orders.index', 'orders.reports', 'payments.show', 'expenses.show', 'orders.orders-by-status', 'orders.create', 'orders.edit', 'orders.show' , 'bookings.registeration-forms.index'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['orders.index', 'orders.orders-by-status'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/orders.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.orders')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->
            @can('bookings.index')

            <div class="menu-item">

                <a href="{{route('orders.index')}}" class="menu-link py-3 {{isActiveRoute('orders.index')}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.orders')])</span>

                </a>

            </div>
            @endcan

            @can('bookings.registeration-forms.index')

            <div class="menu-item">

                <a href="{{route('bookings.registeration-forms.index')}}" class="menu-link py-3 {{isActiveRoute('bookings.registeration-forms.index')}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.registration_forms')</span>

                </a>

            </div>
            @endcan

            @can('bookings.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('orders.create')}}" class="menu-link py-3 {{ isActiveRoute('orders.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.orders')])</span>

                </a>

            </div>

            @endcan
            @can('bookings.pending')

            <div class="menu-item">

                <a class="menu-link {{isActiveURLSegment('pending', 2)}}" title="@lang('dashboard.pending_desc')"

                    href="{{ route('orders.index', ['status' => 'pending']) }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('apis.pending_orders')</span>

                </a>

            </div>

            @endcan


            @can('bookings.approved')
            <div class="menu-item">

                <a href="{{ route('orders.index', ['status' => 'approved']) }}" title="@lang('dashboard.approved_desc')"

                    class="menu-link py-3 {{isActiveURLSegment('approved', 2)}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.delegate_accept_orders')</span>

                </a>

            </div>
            @endcan

            @can('bookings.canceled')
            <div class="menu-item">

                <a href="{{ route('orders.index', ['status' => 'canceled']) }}" title="@lang('dashboard.canceled_desc')"

                    class="menu-link py-3 {{isActiveURLSegment('canceled', 2)}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('apis.cancelled_orders')</span>

                </a>

            </div>
            @endcan
            @can('bookings.postponed')
            <div class="menu-item">

                <a href="{{ route('orders.index', ['status' => 'delayed']) }}" title="@lang('dashboard.delayed_desc')"

                    class="menu-link py-3 {{isActiveURLSegment('delayed', 2)}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.delayed_orders')</span>

                </a>

            </div>
            @endcan
            @can('bookings.completed')
            <div class="menu-item">

                <a href="{{ route('orders.index', ['status' => 'completed']) }}"

                    title="@lang('dashboard.completed_desc')"

                    class="menu-link py-3 {{isActiveURLSegment('completed', 2)}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('apis.done_orders')</span>

                </a>

            </div>
            @endcan
            @can('bookings.service-site-customer-service.create')
            <div class="menu-item">
                <a href="{{ route('bookings.service-site-customer-service.create') }}" class="menu-link py-3 {{ isActiveRoute('bookings.service-site-customer-service.create') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.service_site_customer_service')])</span>
                </a>
            </div>
            @endcan
            @can('bookings.internal-notes.create')
            <div class="menu-item">
                <a href="{{ route('bookings.internal-notes.index') }}" class="menu-link py-3">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.internal_notes')])</span>
                </a>
            </div>
            @endcan
            @can('bookings.internal-notes.index')
            <div class="menu-item">
                <a href="{{ route('bookings.internal-notes.index') }}" class="menu-link py-3 {{ isActiveRoute('bookings.internal-notes.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.internal_notes')</span>
                </a>
            </div>
            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan


    @can('contact-guides.index')
    <!-- Contacts (Contact Guide) -->
    <div class="menu-item menu-sub-indention menu-accordion {{areActiveRoutes(['contact-guides.index','contact-guides.create','contact-guides.edit'])}}" data-kt-menu-trigger="click">

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['contact-guides.index','contact-guides.create','contact-guides.edit'])}}">
            <span class="menu-icon">
                <i class="bi bi-people fs-3"></i>
            </span>
            <span class="menu-title">@lang('dashboard.contacts')</span>
            <span class="menu-arrow"></span>
        </a>

        <div class="menu-sub menu-sub-accordion pt-3">
            <div class="menu-item">
                <a href="{{ route('contact-guides.index') }}" class="menu-link py-3 {{ isActiveRoute('contact-guides.index') }}">
                    <span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.contacts')])</span>
                </a>
            </div>
            @can('contact-guides.create')

            <div class="menu-item">
                <a href="{{ route('contact-guides.create') }}" class="menu-link py-3 {{ isActiveRoute('contact-guides.create') }}">
                    <span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
                    <span class="menu-title">@lang('dashboard.add_title', ['page_title' => __('dashboard.contact')])</span>
                </a>
            </div>
            @endcan
        </div>
    </div>
    @endcan

    @if(Gate::allows('bank-accounts.index') || Gate::allows('expenses.index'))

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['bank-accounts.index', 'expenses.index'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['bank-accounts.index', 'expenses.index'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/payments.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.financial_system')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                @can('bank-accounts.index')

                <!--begin::Menu item-->

                <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['bank-accounts.index', 'bank-accounts.create', 'payments.create', 'payments.edit', 'payments.create-bank-account', 'transactions.index', 'bank-accounts.edit', 'bank-accounts.show', 'bank-accounts.returns'])}}"

                    data-kt-menu-trigger="click">

                    <!--begin::Menu link-->

                    <a href="#"

                        class="menu-link py-3 {{areActiveRoutes(['bank-accounts.index', 'bank-accounts.create', 'payments.create-bank-account', 'bank-accounts.edit', 'bank-accounts.returns'])}}">

                        <span class="menu-icon">

                            <img src="{{ asset('images/bank-accounts.png') }}" style="width:25px;height:25px">

                        </span>

                        <span class="menu-title">@lang('dashboard.bank-accounts')</span>

                        <span class="menu-arrow"></span>

                    </a>

                    <!--end::Menu link-->

                    <!--begin::Menu sub-->

                    <div class="menu-sub menu-sub-accordion pt-3">

                        <!--begin::Menu item-->

                        <div class="menu-item">

                            <a href="{{ route('bank-accounts.index') }}"

                                class="menu-link py-3  {{ isActiveRoute('bank-accounts.index') }}">

                                <span class="menu-bullet">

                                    <span class="bullet bullet-dot"></span>

                                </span>

                                <span

                                    class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.bank-accounts')])</span>

                            </a>

                        </div>

                        <!--end::Menu item-->

                        @can('bank-accounts.create')

                        <!--begin::Menu item-->

                        <div class="menu-item">

                            <a href="{{route('bank-accounts.create')}}"

                                class="menu-link py-3 {{ isActiveRoute('bank-accounts.create') }}">

                                <span class="menu-bullet">

                                    <span class="bullet bullet-dot"></span>

                                </span>

                                <span

                                    class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.bank-accounts')])</span>

                            </a>

                        </div>

                        @endcan

                        @can('bank-accounts.transfer')

                        <!--begin::Menu item-->

                        <div class="menu-item">

                            <a href="{{route('bank-accounts.transfer')}}"

                                class="menu-link py-3 {{ isActiveRoute('bank-accounts.transfer') }}">

                                <span class="menu-bullet">

                                    <span class="bullet bullet-dot"></span>

                                </span>

                                <span class="menu-title">@lang('dashboard.switch_accounts')</span>

                            </a>

                        </div>

                        @endcan

                        @can('transactions.index')
                        <!-- Unapproved transactions central review -->
                        <div class="menu-item">
                            <a href="{{ route('bank.unapproved_transactions') }}" class="menu-link py-3 {{ isActiveRoute('bank.unapproved_transactions') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">@lang('dashboard.unapproved_transactions')</span>
                            </a>
                        </div>
                        @endcan

                        @can('financial.payment-links.transactions.index')
                        <!-- Payment Links Report -->
                        <div class="menu-item">
                            <a href="{{ route('financial.payment-links.transactions.index') }}" class="menu-link py-3 {{ isActiveRoute('financial.payment-links.transactions.index') }}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">@lang('dashboard.payment_link_transactions')</span>
                            </a>
                        </div>
                        @endcan

                        <!--end::Menu item-->

                        @can('transactions.index')

                        <!--begin::Menu item-->

                        <div class="menu-item">

                            <a href="{{route('transactions.index')}}"

                                class="menu-link py-3 {{ isActiveRoute('transactions.index') }}">

                                <span class="menu-bullet">

                                    <span class="bullet bullet-dot"></span>

                                </span>

                                <span

                                    class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.transactions')])</span>

                            </a>

                        </div>

                        @endcan

                        @can('bank-accounts.returns')
                        <!--begin::Menu item-->
                        <div class="menu-item">
                            <a href="{{route('bank-accounts.returns')}}" class="menu-link py-3 {{isActiveRoute('bank-accounts.returns')}}">
                                <span class="menu-bullet">
                                    <span class="bullet bullet-dot"></span>
                                </span>
                                <span class="menu-title">@lang('dashboard.insurance_returns')</span>
                            </a>
                        </div>
                        <!--end::Menu item-->
                        @endcan

                    </div>

                    <!--end::Menu sub-->

                </div>

                <!--end::Menu item-->

                @endcan

                @can('expenses.index')

                <!--begin::Menu item-->

                <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['expenses.index', 'expenses.edit', 'expenses.show', 'expenses.create'])}}"

                    data-kt-menu-trigger="click">

                    <!--begin::Menu link-->

                    <a href="#" class="menu-link py-3 {{areActiveRoutes(['expenses.index'])}}">

                        <span class="menu-icon">

                            <img src="{{ asset('images/expenses.png') }}" style="width:25px;height:25px">

                        </span>

                        <span class="menu-title">@lang('dashboard.expenses')</span>

                        <span class="menu-arrow"></span>

                    </a>

                    <!--end::Menu link-->



                    <!--begin::Menu sub-->

                    <div class="menu-sub menu-sub-accordion pt-3">

                        <!--begin::Menu item-->

                        <div class="menu-item">

                            <a href="{{route('expenses.index')}}"

                                class="menu-link py-3 {{isActiveRoute('expenses.index')}}">

                                <span class="menu-bullet">

                                    <span class="bullet bullet-dot"></span>

                                </span>

                                <span

                                    class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.expenses')])</span>

                            </a>

                        </div>

                        @can('expenses.create')

                        <!--begin::Menu item-->

                        <div class="menu-item">

                            <a href="{{route('expenses.create')}}"

                                class="menu-link py-3 {{ isActiveRoute('expenses.create') }}">

                                <span class="menu-bullet">

                                    <span class="bullet bullet-dot"></span>

                                </span>

                                <span

                                    class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.expenses')])</span>

                            </a>

                        </div>

                        @endcan

                    </div>

                    <!--end::Menu sub-->

                </div>

                <!--end::Menu item-->

                @endcan



            </div>

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endif

    @can('expense-items.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['expense-items.index', 'expense-items.create', 'expense-items.edit', 'expense-items.show'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['expense-items.index'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/expense-items.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.expense-items')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('expense-items.index')}}"

                    class="menu-link py-3 {{isActiveRoute('expense-items.index')}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.expense-items')])</span>

                </a>

            </div>

            @can('expense-items.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('expense-items.create')}}"

                    class="menu-link py-3 {{ isActiveRoute('expense-items.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span

                        class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.expense-items')])</span>

                </a>

            </div>

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan





    @can('payments.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion  {{areActiveRoutes(['payments.index', 'payments.create', 'payments.edit', 'payments.show', 'general_payments.index', 'general_payments.create'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['payments.index', 'general_payments.index'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/payments.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.payments')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('payments.index')}}" class="menu-link py-3 {{isActiveRoute('payments.index')}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.reservation_revenue')</span>

                </a>

            </div>

            <!--end::Menu item-->


            @can('general_payments.index')
            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('general_payments.index')}}" class="menu-link py-3 {{isActiveRoute('general_payments.index')}}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.general_payments')</span>

                </a>

            </div>

            <!--end::Menu item-->
            @endcan


            @can('general_payments.create_add_funds')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{route('general_payments.create_add_funds')}}" class="menu-link py-3 {{ isActiveRoute('general_payments.create_add_funds') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.payment')])</span>

                </a>

            </div>

            @endcan

            <!--end::Menu item-->

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan



    @can('tasks.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion {{areActiveRoutes(['tasks.index', 'tasks.create', 'tasks.edit', 'tasks.reports','employee.tasks', 'task-types.index', 'task-types.create', 'task-types.edit', 'task-types.show'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['tasks.index', 'tasks.create', 'tasks.edit', 'tasks.reports', 'task-types.index', 'task-types.create', 'task-types.edit', 'task-types.show'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/tasks.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.tasks')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('tasks.index') }}" class="menu-link py-3 {{ isActiveRoute('tasks.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.tasks')])</span>

                </a>

            </div>

            <!--end::Menu item-->



            @can('tasks.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('tasks.create') }}" class="menu-link py-3 {{ isActiveRoute('tasks.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.add_task_title', ['page_title' => __('dashboard.tasks')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan



            @can('tasks.reports')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('tasks.reports') }}" class="menu-link py-3 {{ isActiveRoute('tasks.reports') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.task_reports')</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan


            @can('tasks.task-types.index')

            <!-- Task Types -->

            <div class="menu-item">

                <a href="{{ route('task-types.index') }}" class="menu-link py-3 {{ isActiveRoute('task-types.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.task_types')</span>

                </a>

            </div>

            <!--end::Menu item-->
            @endcan



            @can('tasks.index')

            <!-- Employee Tasks -->

            <div class="menu-item">

                <a href="{{ route('employee.tasks') }}" class="menu-link py-3 {{ isActiveRoute('employee.tasks') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.my_tasks')</span>

                </a>

            </div>

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan

    @can('daily-reports.index')

    <div class="menu-item menu-sub-indention menu-accordion {{ areActiveRoutes(['daily-reports.index', 'daily-reports.create', 'daily-reports.edit', 'daily-reports.export']) }}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{ areActiveRoutes(['daily-reports.index', 'daily-reports.create', 'daily-reports.edit']) }}">

            <span class="menu-icon">

                <img src="{{ asset('images/daily-reports.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.daily_reports')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('daily-reports.index') }}" class="menu-link py-3 {{ isActiveRoute('daily-reports.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_daily_reports')</span>

                </a>

            </div>

            <!--end::Menu item-->



            @can('daily-reports.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('daily-reports.create') }}" class="menu-link py-3 {{ isActiveRoute('daily-reports.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.create_daily_report')</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    @endcan

    @if(Gate::allows('equipment.index'))

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion {{areActiveRoutes([

        'equipment-directories.index',

        'equipment.all-locations',

        'equipment-directories.create',

        'equipment-directories.edit',

        'equipment-directories.items.index',

        'equipment-directories.items.create',

        'equipment-directories.items.edit',

    ])}}" data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes([

            'equipment-directories.index',

            'equipment.all-locations',

            'equipment-directories.create',

            'equipment-directories.edit',

            'equipment-directories.items.index',

            'equipment-directories.items.create',

            'equipment-directories.items.edit',

        ])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/equipments.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.equipment_directories')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('equipment-directories.index') }}" class="menu-link py-3 {{ isActiveRoute('equipment-directories.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_directories')</span>

                </a>

            </div>

            <!--end::Menu item-->

            <!--begin::Menu item-->

            @can('equipment.all-locations')
            <div class="menu-item">

                <a href="{{ route('equipment.all-locations') }}" class="menu-link py-3 {{ isActiveRoute('equipment.all-locations') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.equipment_locations_statistics')</span>

                </a>

            </div>
            @endcan

            <!--end::Menu item-->



            @if(Gate::allows('equipment.create'))

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('equipment-directories.create') }}" class="menu-link py-3 {{ isActiveRoute('equipment-directories.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.create_directory')</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endif

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endif

    @can('camp-reports.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion {{areActiveRoutes(['camp-reports.index', 'camp-reports.create', 'camp-reports.edit', 'camp-reports.show', 'camp-reports.summary'])}}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{areActiveRoutes(['camp-reports.index', 'camp-reports.create', 'camp-reports.edit', 'camp-reports.show', 'camp-reports.summary'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/camps.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.camp_reports')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->



        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('camp-reports.index') }}" class="menu-link py-3 {{ isActiveRoute('camp-reports.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.camp_reports')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @can('camp-reports.summary')
            <div class="menu-item">

                <a href="{{ route('camp-reports.summary') }}" class="menu-link py-3 {{ isActiveRoute('camp-reports.summary') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.camp_reports_summary')</span>

                </a>

            </div>
            @endcan

            @can('camp-reports.new_camps.index')
            <div class="menu-item">
                <a href="{{ route('camp-reports.new-camps') }}" class="menu-link py-3 {{ isActiveRoute('camp-reports.new-camps') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.camp_reports_new_camps')</span>
                </a>
            </div>
            @endcan

            <!--end::Menu item-->



            @can('camp-reports.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('camp-reports.create') }}" class="menu-link py-3 {{ isActiveRoute('camp-reports.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.camp_report')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan

    @can('meetings.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion {{ areActiveRoutes(['meetings.index', 'meetings.create', 'meetings.edit', 'meetings.show','meeting-locations.index','meeting-locations.create','meeting-locations.edit']) }}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{ areActiveRoutes(['meetings.index', 'meetings.create', 'meetings.edit','meeting-locations.index','meeting-locations.create','meeting-locations.edit']) }}">

            <span class="menu-icon">

                <img src="{{ asset('images/meetings.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.meetings')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->


        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            @can('meeting-locations.index')
            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('meeting-locations.index') }}" class="menu-link py-3 {{ isActiveRoute('meeting-locations.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.meeting_locations')])</span>

                </a>

            </div>
            @endcan
            <!--end::Menu item-->

            @can('meetings.index')
            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('meetings.index') }}" class="menu-link py-3 {{ isActiveRoute('meetings.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.meetings')])</span>

                </a>

            </div>

            <!--end::Menu item-->
            @endcan




            @can('meetings.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('meetings.create') }}" class="menu-link py-3 {{ isActiveRoute('meetings.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.create_title', ['page_title' => __('dashboard.meeting')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan

    @can('violations.index')

    <!--begin::Menu item-->

    <div class="menu-item menu-sub-indention menu-accordion {{ areActiveRoutes(['violations.index', 'violations.create', 'violations.edit','violation-types.index', 'violation-types.create', 'violation-types.edit']) }}"

        data-kt-menu-trigger="click">

        <!--begin::Menu link-->

        <a href="#" class="menu-link py-3 {{ areActiveRoutes(['violations.index', 'violations.create', 'violations.edit','violation-types.index', 'violation-types.create', 'violation-types.edit']) }}">

            <span class="menu-icon">

                <img src="{{ asset('images/violations.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.violations')</span>

            <span class="menu-arrow"></span>

        </a>

        <!--end::Menu link-->


        <!--begin::Menu sub-->

        <div class="menu-sub menu-sub-accordion pt-3">

            @can('violation-types.index')
            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('violation-types.index') }}" class="menu-link py-3 {{ isActiveRoute('violation-types.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.violation_types')])</span>

                </a>

            </div>

            <!--end::Menu item-->
            @endcan
            <!--begin::Menu item-->

            @can('violations.index')

            <div class="menu-item">

                <a href="{{ route('violations.index') }}" class="menu-link py-3 {{ isActiveRoute('violations.index') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.all_title', ['page_title' => __('dashboard.violations')])</span>

                </a>

            </div>

            <!--end::Menu item-->
            @endcan


            @can('violations.create')

            <!--begin::Menu item-->

            <div class="menu-item">

                <a href="{{ route('violations.create') }}" class="menu-link py-3 {{ isActiveRoute('violations.create') }}">

                    <span class="menu-bullet">

                        <span class="bullet bullet-dot"></span>

                    </span>

                    <span class="menu-title">@lang('dashboard.add_title', ['page_title' => __('dashboard.violation')])</span>

                </a>

            </div>

            <!--end::Menu item-->

            @endcan

        </div>

        <!--end::Menu sub-->

    </div>

    <!--end::Menu item-->

    @endcan

    @can('financial-reports.index')

    <div class="menu-item">

        <!--begin::Menu link-->

        <a href="{{ route('financial-reports.index') }}" class="menu-link py-3 {{areActiveRoutes(['reprots'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/reprots.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.financial_reports')</span>

        </a>

        <!--end::Menu link-->

    </div>

    @endcan



    @can('statistics.index')

    <div class="menu-item">

        <a href="{{ route('statistics.index') }}" class="menu-link py-3" title="@lang('dashboard.statistics')">

            <span class="menu-icon">

                <img src="{{ asset('images/roles.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.statistics')</span>

        </a>

    </div>

    @endcan

    @can('scheduling.index')

    <div class="menu-item">

        <!--begin::Menu link-->

        <a href="{{ route('calender') }}" class="menu-link py-3 {{areActiveRoutes(['calender'])}}">

            <span class="menu-icon">

                <img src="{{ asset('images/calender.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.calender')</span>

        </a>

        <!--end::Menu link-->

    </div>

    @endcan

    @can('terms-settings.index')

    <div class="menu-item">

        <!--begin::Menu link-->

        <a href="{{ route('terms_sittngs.index')}}" class="menu-link py-3 {{ isActiveRoute('terms_sittngs.index') }}">

            <span class="menu-icon">

                <img src="{{ asset('images/rules.png') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.terms_setting')</span>

        </a>

        <!--end::Menu link-->

    </div>

    @endcan
    @can('pages.index')
    <!--begin::Menu item-->
    <div class="menu-item menu-sub-indention menu-accordion {{areActiveRoutes(['pages.index', 'pages.create', 'pages.edit'])}}"
        data-kt-menu-trigger="click">
        <!--begin::Menu link-->
        <a href="#" class="menu-link py-3 {{areActiveRoutes(['pages.index', 'pages.create', 'pages.edit'])}}">
            <span class="menu-icon">
                <img src="https://cdn-icons-png.flaticon.com/512/2098/2098402.png" style="width:25px;height:25px" alt="Settings">
            </span>
            <span class="menu-title">@lang('dashboard.pages_display_settings')</span>
            <span class="menu-arrow"></span>
        </a>
        <!--end::Menu link-->

        <!--begin::Menu sub-->
        <div class="menu-sub menu-sub-accordion pt-3">
            <!--begin::Menu item-->
            <div class="menu-item">
                <a href="{{ route('pages.index') }}" class="menu-link py-3 {{ isActiveRoute('pages.index') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.all_pages')</span>
                </a>
            </div>

            <!--end::Menu item-->
            @can('pages.create')
            <!--begin::Menu item-->
            <div class="menu-item">
                <a href="{{ route('pages.create') }}" class="menu-link py-3 {{ isActiveRoute('pages.create') }}">
                    <span class="menu-bullet">
                        <span class="bullet bullet-dot"></span>
                    </span>
                    <span class="menu-title">@lang('dashboard.create_new_page_display_settings')</span>
                </a>
            </div>
            <!--end::Menu item-->
            @endcan
        </div>
        <!--end::Menu sub-->
    </div>
    <!--end::Menu item-->
    @endcan
    @can('pages.reservations.board.today')
        <div class="menu-item">

        <!--begin::Menu link-->

            <a href="{{ route('pages.reservations.board.today') }}" class="menu-link py-3 {{ isActiveroute('pages.reservations.board.today') }} {{ isActiveroute('pages.reservations.board') }}">
            <span class="menu-icon">

                <img class="rounded-circle" src="{{ asset('images/3961373.jpg') }}" style="width:25px;height:25px">

            </span>

            <span class="menu-title">@lang('dashboard.orders') - @lang('dashboard.today')</span>

        </a>

        <!--end::Menu link-->

    </div>
    @endcan
    @can('pages.reservations.board.upcoming')
            <div class="menu-item">

        <!--begin::Menu link-->

            <a href="{{ route('pages.reservations.board.upcoming') }}" class="menu-link py-3 {{ isActiveroute('pages.reservations.board.upcoming') }}">
            <span class="menu-icon">

                <img class="rounded-circle" src="{{ asset('images/3899259.jpg') }}" style="width:25px;height:25px">

            </span>

                <span class="menu-title">@lang('dashboard.orders') - @lang('dashboard.upcoming')</span>

        </a>

        <!--end::Menu link-->

    </div>
    @endcan
    @can('pages.tasks.index')
                <div class="menu-item">

        <!--begin::Menu link-->

            <a href="{{ route('pages.tasks.index') }}" class="menu-link py-3 {{ request()->routeIs('pages.tasks.*') ? 'active' : '' }}">
            <span class="menu-icon">

                <img class="rounded-circle" src="{{ asset('images/icon-business-target-project-tasks-list-time.jpg') }}" style="width:25px;height:25px">

            </span>

                <span class="menu-title">@lang('dashboard.upcoming_tasks')</span>

        </a>

        <!--end::Menu link-->

    </div>
    @endcan
    @can('attendance.index')
    <!--begin::Menu item-->
    <div class="menu-item">
        <a href="{{ config('services.attendance.url', 'https://www.mawqoot.com/ar/login') }}" target="_blank" class="menu-link py-3">
            <span class="menu-icon">
                <img src="{{asset('images/attendance.png')}}" style="width:25px;height:25px" alt="Attendance">
            </span>
            <span class="menu-title">@lang('dashboard.attendance_departure_system')</span>
        </a>
    </div>
    <!--end::Menu item-->
    @endcan
</div>

@endauth
