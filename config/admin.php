<?php

return [

    /*
    |--------------------------------------------------------------------------
    | dcat-admin name
    |--------------------------------------------------------------------------
    |
    | This value is the name of dcat-admin, This setting is displayed on the
    | login page.
    |
    */
    'name' => 'Dcat Admin',

    /*
    |--------------------------------------------------------------------------
    | dcat-admin logo
    |--------------------------------------------------------------------------
    |
    | The logo of all admin pages. You can also set it as an image by using a
    | `img` tag, eg '<img src="http://logo-url" alt="Admin logo">'.
    |
    */
    'logo' => '<img src="/vendor/dcat-admin/images/logo.png" width="35"> &nbsp;Dcat Admin',

    /*
    |--------------------------------------------------------------------------
    | dcat-admin mini logo
    |--------------------------------------------------------------------------
    |
    | The logo of all admin pages when the sidebar menu is collapsed. You can
    | also set it as an image by using a `img` tag, eg
    | '<img src="http://logo-url" alt="Admin logo">'.
    |
    */
    'logo-mini' => '<img src="/vendor/dcat-admin/images/logo.png">',

    /*
    |--------------------------------------------------------------------------
    | dcat-admin favicon
    |--------------------------------------------------------------------------
    |
    */
    'favicon' => null,

    /*
     |--------------------------------------------------------------------------
     | User default avatar
     |--------------------------------------------------------------------------
     |
     | Set a default avatar for newly created users.
     |
     */
    'default_avatar' => '@admin/images/default-avatar.jpg',

    /*
    |--------------------------------------------------------------------------
    | dcat-admin route settings
    |--------------------------------------------------------------------------
    |
    | The routing configuration of the admin page, including the path prefix,
    | the controller namespace, and the default middleware. If you want to
    | access through the root path, just set the prefix to empty string.
    |
    */
    'route' => [
        'domain' => env('ADMIN_ROUTE_DOMAIN'),

        'prefix' => env('ADMIN_ROUTE_PREFIX', 'admin'),

        'namespace' => 'App\\Admin\\Controllers',

        'middleware' => ['web', 'admin'],

        'enable_session_middleware' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin install directory
    |--------------------------------------------------------------------------
    |
    | The installation directory of the controller and routing configuration
    | files of the administration page. The default is `app/Admin`, which must
    | be set before running `artisan admin::install` to take effect.
    |
    */
    'directory' => app_path('Admin'),

    /*
    |--------------------------------------------------------------------------
    | dcat-admin html title
    |--------------------------------------------------------------------------
    |
    | Html title for all pages.
    |
    */
    'title' => 'Admin',

    /*
    |--------------------------------------------------------------------------
    | Assets hostname
    |--------------------------------------------------------------------------
    |
   */
    'assets_server' => env('ADMIN_ASSETS_SERVER'),

    /*
    |--------------------------------------------------------------------------
    | Access via `https`
    |--------------------------------------------------------------------------
    |
    | If your page is going to be accessed via https, set it to `true`.
    |
    */
    'https' => env('ADMIN_HTTPS', false),

    /*
    |--------------------------------------------------------------------------
    | dcat-admin auth setting
    |--------------------------------------------------------------------------
    |
    | Authentication settings for all admin pages. Include an authentication
    | guard and a user provider setting of authentication driver.
    |
    | You can specify a controller for `login` `logout` and other auth routes.
    |
    */
    'auth' => [
        'enable' => true,

        'controller' => App\Admin\Controllers\AuthController::class,

        'guard' => 'admin',

        'guards' => [
            'admin' => [
                'driver'   => 'session',
                'provider' => 'admin',
            ],
        ],

        'providers' => [
            'admin' => [
                'driver' => 'eloquent',
                'model'  => Dcat\Admin\Models\Administrator::class,
            ],
        ],

        // Add "remember me" to login form
        'remember' => false,

        // Login rate limiting
        'login_throttle' => [
            'enabled' => true,
            'max_attempts' => env('ADMIN_LOGIN_MAX_ATTEMPTS', 5),
            'decay_minutes' => env('ADMIN_LOGIN_DECAY_MINUTES', 1),
        ],

        // All method to path like: auth/users/*/edit
        // or specific method to path like: get:auth/users.
        'except' => [
            'auth/login',
            'auth/logout',
            'auth/2fa',
        ],

        'enable_session_middleware' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Login security settings
    |--------------------------------------------------------------------------
    |
    | Configure reCAPTCHA and Google 2FA protection for the admin login.
    | Values can also be overridden from the admin settings page.
    |
    */
    'security' => [
        'recaptcha' => [
            'enabled' => env('ADMIN_RECAPTCHA_ENABLED', false),
            'site_key' => env('ADMIN_RECAPTCHA_SITE_KEY'),
            'secret_key' => env('ADMIN_RECAPTCHA_SECRET_KEY'),
            'verify_url' => env('ADMIN_RECAPTCHA_VERIFY_URL', 'https://www.google.com/recaptcha/api/siteverify'),
            // SSRF hardening: only allow posting to these endpoints.
            'allowed_verify_urls' => [
                'https://www.google.com/recaptcha/api/siteverify',
            ],
            // Network timeouts (seconds).
            'timeout_seconds' => env('ADMIN_RECAPTCHA_TIMEOUT', 3),
            'connect_timeout_seconds' => env('ADMIN_RECAPTCHA_CONNECT_TIMEOUT', 3),
            'score_threshold' => 0.5,
        ],
        'google2fa' => [
            'enabled' => env('ADMIN_GOOGLE2FA_ENABLED', false),
            'issuer' => env('ADMIN_GOOGLE2FA_ISSUER', env('APP_NAME', 'Admin')),
            'window' => 1,
        ],
        'login' => [
            'background' => [
                'image' => '@admin/images/login-bg.svg',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | The global Grid setting
    |--------------------------------------------------------------------------
    */
    'grid' => [

        // The global Grid action display class.
        'grid_action_class' => Dcat\Admin\Grid\Displayers\DropdownActions::class,

        // The global Grid batch action display class.
        'batch_action_class' => Dcat\Admin\Grid\Tools\BatchActions::class,

        // The global Grid pagination display class.
        'paginator_class' => Dcat\Admin\Grid\Tools\Paginator::class,

        'actions' => [
            'view' => Dcat\Admin\Grid\Actions\Show::class,
            'edit' => Dcat\Admin\Grid\Actions\Edit::class,
            'quick_edit' => Dcat\Admin\Grid\Actions\QuickEdit::class,
            'delete' => Dcat\Admin\Grid\Actions\Delete::class,
            'batch_delete' => Dcat\Admin\Grid\Tools\BatchDelete::class,
        ],

        // The global Grid column selector setting.
        'column_selector' => [
            'store' => Dcat\Admin\Grid\ColumnSelector\SessionStore::class,
            'store_params' => [
                'driver' => 'file',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin permission setting
    |--------------------------------------------------------------------------
    |
    | Permission settings for all admin pages.
    |
    */
    'permission' => [
        // Whether enable permission.
        'enable' => true,

        // Whether enable permission checks for internal admin API routes (/dcat-api/*).
        // If enabled, ensure your permission http_path rules cover the API endpoints you rely on.
        'enable_api' => env('ADMIN_PERMISSION_ENABLE_API', true),

        // All method to path like: auth/users/*/edit
        // or specific method to path like: get:auth/users.
        'except' => [
            '/',
            'auth/login',
            'auth/logout',
            'auth/setting',
            'auth/2fa',
            'auth/2fa/start',
            'auth/2fa/unbind',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin authorization defaults
    |--------------------------------------------------------------------------
    |
    | In strict mode, Action/Form/Widget/Renderable must implement authorize(),
    | otherwise passesAuthorization() will deny by default.
    |
    */
    'authorization' => [
        'strict' => env('ADMIN_AUTHORIZATION_STRICT', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin menu setting
    |--------------------------------------------------------------------------
    |
    */
    'menu' => [
        'cache' => [
            // enable cache or not
            'enable' => false,
            'store'  => 'file',
        ],

        // Whether enable menu bind to a permission.
        'bind_permission' => true,

        // Whether enable role bind to menu.
        'role_bind_menu' => true,

        // Whether enable permission bind to menu.
        'permission_bind_menu' => true,

        'default_icon' => 'feather icon-circle',
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin operation log
    |--------------------------------------------------------------------------
    |
    */
    'operation_log' => [
        // Whether enable operation log.
        'enable' => true,

        // Exclude routes or paths.
        'except' => [],

        // Allowed HTTP methods, empty means use defaults.
        'allowed_methods' => [],

        // Sensitive fields to mask.
        'secret_fields' => ['password', 'password_confirmation'],

        // Max bytes for encoded input, 0 disables truncation.
        'max_input_bytes' => env('ADMIN_OPERATION_LOG_MAX_INPUT_BYTES', 8192),
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin log viewer
    |--------------------------------------------------------------------------
    |
    */
    'log_viewer' => [
        // Whether enable log viewer.
        'enable' => true,

        // Log directory.
        'log_path' => storage_path('logs'),

        // Log file prefix (e.g. laravel -> laravel*.log).
        'log_file_prefix' => 'laravel',

        // Maximum files listed.
        'max_files' => 20,

        // Maximum bytes returned for tail request.
        'max_tail_bytes' => 1048576,
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin upload setting
    |--------------------------------------------------------------------------
    |
    | File system configuration for form upload files and images, including
    | disk and upload path.
    |
    */
    'upload' => [

        // Disk in `config/filesystem.php`.
        'disk' => 'public',

        // Image and file upload path under the disk above.
        'directory' => [
            'image' => 'images',
            'file'  => 'files',
        ],

        // Chunked upload hard limits (server-side validation).
        'chunking' => [
            // Max number of chunks allowed for a single upload session.
            'max_chunks' => env('ADMIN_UPLOAD_MAX_CHUNKS', 2000),

            // Max length of chunked upload session id (`_id`).
            'id_max_length' => env('ADMIN_UPLOAD_ID_MAX_LENGTH', 80),
        ],

        // Editor image upload settings (TinyMCE / EditorMD).
        'editor' => [
            // Max size in KB.
            'max_size_kb' => env('ADMIN_EDITOR_UPLOAD_MAX_SIZE_KB', 10240),

            // Allowed file extensions.
            // Security note: SVG may contain script/event handlers. Enable only if you sanitize SVG or serve from a separate domain.
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Internal API limits
    |--------------------------------------------------------------------------
    |
    | Limits for internal admin API endpoints (e.g. /dcat-api/render payload).
    |
    */
    'api' => [
        // Restrict which class namespaces are allowed to be instantiated via internal API dispatch endpoints
        // (e.g. /dcat-api/action, /dcat-api/form, /dcat-api/value, /dcat-api/render).
        //
        // Leave empty to keep backward compatibility. For better security, set it to your project namespaces,
        // for example: ['App\\Admin\\'] or ['App\\Admin\\', 'Dcat\\Admin\\'].
        'allowed_namespaces' => array_filter(array_map('trim', explode(',', (string) env('ADMIN_API_ALLOWED_NAMESPACES', '')))),

        'render' => [
            // Max payload items allowed for render api.
            'max_payload_items' => env('ADMIN_RENDER_MAX_PAYLOAD_ITEMS', 100),

            // Max payload bytes (JSON-encoded) allowed for render api.
            'max_payload_bytes' => env('ADMIN_RENDER_MAX_PAYLOAD_BYTES', 8192),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | dcat-admin database settings
    |--------------------------------------------------------------------------
    |
    | Here are database settings for dcat-admin builtin model & tables.
    |
    */
    'database' => [

        // Database connection for following tables.
        'connection' => '',

        // User tables and model.
        'users_table' => 'admin_users',
        'users_model' => Dcat\Admin\Models\Administrator::class,

        // Role table and model.
        'roles_table' => 'admin_roles',
        'roles_model' => Dcat\Admin\Models\Role::class,

        // Permission table and model.
        'permissions_table' => 'admin_permissions',
        'permissions_model' => Dcat\Admin\Models\Permission::class,

        // Menu table and model.
        'menu_table' => 'admin_menu',
        'menu_model' => Dcat\Admin\Models\Menu::class,

        // Pivot table for table above.
        'role_users_table'       => 'admin_role_users',
        'role_permissions_table' => 'admin_role_permissions',
        'role_menu_table'        => 'admin_role_menu',
        'permission_menu_table'  => 'admin_permission_menu',
        'settings_table'         => 'admin_settings',
    ],

    /*
    |--------------------------------------------------------------------------
    | Application layout
    |--------------------------------------------------------------------------
    |
    | This value is the layout of admin pages.
    */
    'layout' => [
        // default, blue, blue-light, green
        'color' => 'default',

        // sidebar-separate
        'body_class' => [],

        'horizontal_menu' => false,

        'sidebar_collapsed' => false,

        // light, primary, dark
        'sidebar_style' => 'light',

        'dark_mode_switch' => true,

        // bg-primary, bg-info, bg-warning, bg-success, bg-danger, bg-dark
        'navbar_color' => 'bg-primary',
    ],

    /*
    |--------------------------------------------------------------------------
    | The exception handler class
    |--------------------------------------------------------------------------
    |
    */
    'exception_handler' => Dcat\Admin\Exception\Handler::class,

    /*
    |--------------------------------------------------------------------------
    | Enable default breadcrumb
    |--------------------------------------------------------------------------
    |
    | Whether enable default breadcrumb for every page content.
    */
    'enable_default_breadcrumb' => true,

    /*
    |--------------------------------------------------------------------------
    | Extension
    |--------------------------------------------------------------------------
    */
    /*
     |--------------------------------------------------------------------------
     | Extensions (Composer installed)
     |--------------------------------------------------------------------------
     |
     | Extensions are installed via composer and loaded by Laravel.
     | This list only controls whether a given extension is enabled.
     | Extensions not listed here are treated as disabled.
     |
     | Each item supports:
     | - name: Composer package name (vendor/package)
     | - enabled: true/false
     |
     */
    'extension' => [
        // [
        //     'name' => 'vendor/package-name',
        //     'provider' => Vendor\Package\ExtServiceProvider::class,
        //     'enabled' => true,
        // ],
        // 'vendor/package-name' => [
        //     'provider' => Vendor\Package\ExtServiceProvider::class,
        //     'enabled' => true,
        // ],
    ],
];
