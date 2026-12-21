import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../wayfinder';
/**
 * @see \App\Http\Controllers\ClinicController::index
 * @see app/Http/Controllers/ClinicController.php:28
 * @route '/clinics'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

index.definition = {
    methods: ['get', 'head'],
    url: '/clinics',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\ClinicController::index
 * @see app/Http/Controllers/ClinicController.php:28
 * @route '/clinics'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\ClinicController::index
 * @see app/Http/Controllers/ClinicController.php:28
 * @route '/clinics'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\ClinicController::index
 * @see app/Http/Controllers/ClinicController.php:28
 * @route '/clinics'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\ClinicController::index
 * @see app/Http/Controllers/ClinicController.php:28
 * @route '/clinics'
 */
const indexForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\ClinicController::index
 * @see app/Http/Controllers/ClinicController.php:28
 * @route '/clinics'
 */
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\ClinicController::index
 * @see app/Http/Controllers/ClinicController.php:28
 * @route '/clinics'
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
 * @see \App\Http\Controllers\ClinicController::store
 * @see app/Http/Controllers/ClinicController.php:118
 * @route '/clinics'
 */
export const store = (
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
});

store.definition = {
    methods: ['post'],
    url: '/clinics',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\ClinicController::store
 * @see app/Http/Controllers/ClinicController.php:118
 * @route '/clinics'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\ClinicController::store
 * @see app/Http/Controllers/ClinicController.php:118
 * @route '/clinics'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\ClinicController::store
 * @see app/Http/Controllers/ClinicController.php:118
 * @route '/clinics'
 */
const storeForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\ClinicController::store
 * @see app/Http/Controllers/ClinicController.php:118
 * @route '/clinics'
 */
storeForm.post = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
});

store.form = storeForm;

/**
 * @see \App\Http\Controllers\ClinicController::update
 * @see app/Http/Controllers/ClinicController.php:168
 * @route '/clinics/{clinic}'
 */
export const update = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

update.definition = {
    methods: ['put'],
    url: '/clinics/{clinic}',
} satisfies RouteDefinition<['put']>;

/**
 * @see \App\Http\Controllers\ClinicController::update
 * @see app/Http/Controllers/ClinicController.php:168
 * @route '/clinics/{clinic}'
 */
update.url = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { clinic: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { clinic: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            clinic: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        clinic: typeof args.clinic === 'object' ? args.clinic.id : args.clinic,
    };

    return (
        update.definition.url
            .replace('{clinic}', parsedArgs.clinic.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\ClinicController::update
 * @see app/Http/Controllers/ClinicController.php:168
 * @route '/clinics/{clinic}'
 */
update.put = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

/**
 * @see \App\Http\Controllers\ClinicController::update
 * @see app/Http/Controllers/ClinicController.php:168
 * @route '/clinics/{clinic}'
 */
const updateForm = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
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
 * @see \App\Http\Controllers\ClinicController::update
 * @see app/Http/Controllers/ClinicController.php:168
 * @route '/clinics/{clinic}'
 */
updateForm.put = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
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
 * @see \App\Http\Controllers\ClinicController::subscription
 * @see app/Http/Controllers/ClinicController.php:204
 * @route '/clinics/{clinic}/subscription'
 */
export const subscription = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: subscription.url(args, options),
    method: 'post',
});

subscription.definition = {
    methods: ['post'],
    url: '/clinics/{clinic}/subscription',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\ClinicController::subscription
 * @see app/Http/Controllers/ClinicController.php:204
 * @route '/clinics/{clinic}/subscription'
 */
subscription.url = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { clinic: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { clinic: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            clinic: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        clinic: typeof args.clinic === 'object' ? args.clinic.id : args.clinic,
    };

    return (
        subscription.definition.url
            .replace('{clinic}', parsedArgs.clinic.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\ClinicController::subscription
 * @see app/Http/Controllers/ClinicController.php:204
 * @route '/clinics/{clinic}/subscription'
 */
subscription.post = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: subscription.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\ClinicController::subscription
 * @see app/Http/Controllers/ClinicController.php:204
 * @route '/clinics/{clinic}/subscription'
 */
const subscriptionForm = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: subscription.url(args, options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\ClinicController::subscription
 * @see app/Http/Controllers/ClinicController.php:204
 * @route '/clinics/{clinic}/subscription'
 */
subscriptionForm.post = (
    args:
        | { clinic: number | { id: number } }
        | [clinic: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: subscription.url(args, options),
    method: 'post',
});

subscription.form = subscriptionForm;

const clinics = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    subscription: Object.assign(subscription, subscription),
};

export default clinics;
