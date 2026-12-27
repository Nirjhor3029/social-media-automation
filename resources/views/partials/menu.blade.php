<div id="sidebar" class="c-sidebar c-sidebar-fixed c-sidebar-lg-show">

    <div class="c-sidebar-brand d-md-down-none">
        <a class="c-sidebar-brand-full h4" href="#">
            {{ trans('panel.site_title') }}
        </a>
    </div>

    <ul class="c-sidebar-nav">
        <li class="c-sidebar-nav-item">
            <a href="{{ route('admin.home') }}" class="c-sidebar-nav-link">
                <i class="c-sidebar-nav-icon fas fa-fw fa-tachometer-alt">

                </i>
                {{ trans('global.dashboard') }}
            </a>
        </li>

        {{-- user_management_access --}}
        @can('user_management_access')
            <li
                class="c-sidebar-nav-dropdown {{ request()->is('admin/permissions*') ? 'c-show' : '' }} {{ request()->is('admin/roles*') ? 'c-show' : '' }} {{ request()->is('admin/users*') ? 'c-show' : '' }}">
                <a class="c-sidebar-nav-dropdown-toggle" href="#">
                    <i class="fa-fw fas fa-users c-sidebar-nav-icon">

                    </i>
                    {{ trans('cruds.userManagement.title') }}
                </a>
                <ul class="c-sidebar-nav-dropdown-items">
                    @can('permission_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.permissions.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/permissions') || request()->is('admin/permissions/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-unlock-alt c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.permission.title') }}
                            </a>
                        </li>
                    @endcan
                    @can('role_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.roles.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/roles') || request()->is('admin/roles/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-briefcase c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.role.title') }}
                            </a>
                        </li>
                    @endcan
                    @can('user_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.users.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/users') || request()->is('admin/users/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-user c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.user.title') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcan

        {{-- whatsapp_access --}}
        @can('whatsapp_access')
            <li
                class="c-sidebar-nav-dropdown {{ request()->is('admin/whstapp-subscribers*') ? 'c-show' : '' }} {{ request()->is('admin/whatsapp-groups*') ? 'c-show' : '' }}">
                <a class="c-sidebar-nav-dropdown-toggle" href="#">
                    <i class="fa-fw fab fa-whatsapp c-sidebar-nav-icon">

                    </i>
                    {{ trans('cruds.whatsapp.title') }}
                </a>
                <ul class="c-sidebar-nav-dropdown-items">
                    @can('whstapp_subscriber_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.whstapp-subscribers.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/whstapp-subscribers') || request()->is('admin/whstapp-subscribers/*') ? 'c-active' : '' }}">
                                <i class="fa-fw far fa-user-circle c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.whstappSubscriber.title') }}
                            </a>
                        </li>
                    @endcan
                    @can('whstapp_subscriber_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.whatsapp-queries.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/whatsapp-queries') || request()->is('admin/whatsapp-queries/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-question-circle c-sidebar-nav-icon">

                                </i>
                                Whatsapp Queries
                            </a>
                        </li>
                    @endcan
                    @can('whatsapp_group_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.whatsapp-groups.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/whatsapp-groups') || request()->is('admin/whatsapp-groups/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-users c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.whatsappGroup.title') }}
                            </a>
                        </li>
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.customer-groups.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/customer-groups') || request()->is('admin/customer-groups/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-users c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.customerGroup.title') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcan
        @can('setting_access')
            <li
                class="c-sidebar-nav-dropdown {{ request()->is('admin/customers*') ? 'c-show' : '' }} {{ request()->is('admin/message-templates*') ? 'c-show' : '' }}">
                <a class="c-sidebar-nav-dropdown-toggle" href="#">
                    <i class="fa-fw fas fa-cog c-sidebar-nav-icon">

                    </i>
                    {{ trans('cruds.setting.title') }}
                </a>
                <ul class="c-sidebar-nav-dropdown-items">
                    @can('customer_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.customers.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/customers') || request()->is('admin/customers/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-users c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.customer.title') }}
                            </a>
                        </li>
                    @endcan
                    @can('message_template_access')
                        <li class="c-sidebar-nav-item">
                            <a href="{{ route('admin.message-templates.index') }}"
                                class="c-sidebar-nav-link {{ request()->is('admin/message-templates') || request()->is('admin/message-templates/*') ? 'c-active' : '' }}">
                                <i class="fa-fw fas fa-envelope c-sidebar-nav-icon">

                                </i>
                                {{ trans('cruds.messageTemplate.title') }}
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcan
        <li class="c-sidebar-nav-item">
            <a href="{{ route('admin.dev-guide') }}"
                class="c-sidebar-nav-link {{ request()->is('admin/dev-guide') ? 'c-active' : '' }}">
                <i class="fa-fw fas fa-book c-sidebar-nav-icon">

                </i>
                Dev Guide — Send OTP
            </a>
        </li>
        @if (file_exists(app_path('Http/Controllers/Auth/ChangePasswordController.php')))
            @can('profile_password_edit')
                <li class="c-sidebar-nav-item">
                    <a class="c-sidebar-nav-link {{ request()->is('profile/password') || request()->is('profile/password/*') ? 'c-active' : '' }}"
                        href="{{ route('profile.password.edit') }}">
                        <i class="fa-fw fas fa-key c-sidebar-nav-icon">
                        </i>
                        {{ trans('global.change_password') }}
                    </a>
                </li>
            @endcan
        @endif
        <li class="c-sidebar-nav-item">
            <a href="#" class="c-sidebar-nav-link"
                onclick="event.preventDefault(); document.getElementById('logoutform').submit();">
                <i class="c-sidebar-nav-icon fas fa-fw fa-sign-out-alt">

                </i>
                {{ trans('global.logout') }}
            </a>
        </li>
    </ul>

</div>