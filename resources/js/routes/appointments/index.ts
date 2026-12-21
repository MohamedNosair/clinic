import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../wayfinder';
/**
 * @see \App\Http\Controllers\AppointmentController::index
 * @see app/Http/Controllers/AppointmentController.php:24
 * @route '/appointments'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

index.definition = {
    methods: ['get', 'head'],
    url: '/appointments',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\AppointmentController::index
 * @see app/Http/Controllers/AppointmentController.php:24
 * @route '/appointments'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\AppointmentController::index
 * @see app/Http/Controllers/AppointmentController.php:24
 * @route '/appointments'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AppointmentController::index
 * @see app/Http/Controllers/AppointmentController.php:24
 * @route '/appointments'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\AppointmentController::index
 * @see app/Http/Controllers/AppointmentController.php:24
 * @route '/appointments'
 */
const indexForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AppointmentController::index
 * @see app/Http/Controllers/AppointmentController.php:24
 * @route '/appointments'
 */
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AppointmentController::index
 * @see app/Http/Controllers/AppointmentController.php:24
 * @route '/appointments'
 */
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'get',
});

index.form = indexForm;

/**
 * @see \App\Http\Controllers\AppointmentController::store
 * @see app/Http/Controllers/AppointmentController.php:116
 * @route '/appointments'
 */
export const store = (
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
});

store.definition = {
    methods: ['post'],
    url: '/appointments',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\AppointmentController::store
 * @see app/Http/Controllers/AppointmentController.php:116
 * @route '/appointments'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\AppointmentController::store
 * @see app/Http/Controllers/AppointmentController.php:116
 * @route '/appointments'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\AppointmentController::store
 * @see app/Http/Controllers/AppointmentController.php:116
 * @route '/appointments'
 */
const storeForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\AppointmentController::store
 * @see app/Http/Controllers/AppointmentController.php:116
 * @route '/appointments'
 */
storeForm.post = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
});

store.form = storeForm;

/**
 * @see \App\Http\Controllers\AppointmentController::update
 * @see app/Http/Controllers/AppointmentController.php:145
 * @route '/appointments/{appointment}'
 */
export const update = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

update.definition = {
    methods: ['put'],
    url: '/appointments/{appointment}',
} satisfies RouteDefinition<['put']>;

/**
 * @see \App\Http\Controllers\AppointmentController::update
 * @see app/Http/Controllers/AppointmentController.php:145
 * @route '/appointments/{appointment}'
 */
update.url = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { appointment: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { appointment: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            appointment: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        appointment:
            typeof args.appointment === 'object'
                ? args.appointment.id
                : args.appointment,
    };

    return (
        update.definition.url
            .replace('{appointment}', parsedArgs.appointment.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\AppointmentController::update
 * @see app/Http/Controllers/AppointmentController.php:145
 * @route '/appointments/{appointment}'
 */
update.put = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

/**
 * @see \App\Http\Controllers\AppointmentController::update
 * @see app/Http/Controllers/AppointmentController.php:145
 * @route '/appointments/{appointment}'
 */
const updateForm = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\AppointmentController::update
 * @see app/Http/Controllers/AppointmentController.php:145
 * @route '/appointments/{appointment}'
 */
updateForm.put = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

update.form = updateForm;

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
export const status = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'patch'> => ({
    url: status.url(args, options),
    method: 'patch',
});

status.definition = {
    methods: ['patch'],
    url: '/appointments/{appointment}/status',
} satisfies RouteDefinition<['patch']>;

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
status.url = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { appointment: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { appointment: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            appointment: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        appointment:
            typeof args.appointment === 'object'
                ? args.appointment.id
                : args.appointment,
    };

    return (
        status.definition.url
            .replace('{appointment}', parsedArgs.appointment.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
status.patch = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'patch'> => ({
    url: status.url(args, options),
    method: 'patch',
});

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
const statusForm = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: status.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
statusForm.patch = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: status.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

status.form = statusForm;

const appointments = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    status: Object.assign(status, status),
};

export default appointments;
