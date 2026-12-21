import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../wayfinder';
/**
 * @see \App\Http\Controllers\PatientController::lookup
 * @see app/Http/Controllers/PatientController.php:202
 * @route '/patients/lookup'
 */
export const lookup = (
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: lookup.url(options),
    method: 'get',
});

lookup.definition = {
    methods: ['get', 'head'],
    url: '/patients/lookup',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\PatientController::lookup
 * @see app/Http/Controllers/PatientController.php:202
 * @route '/patients/lookup'
 */
lookup.url = (options?: RouteQueryOptions) => {
    return lookup.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\PatientController::lookup
 * @see app/Http/Controllers/PatientController.php:202
 * @route '/patients/lookup'
 */
lookup.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: lookup.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::lookup
 * @see app/Http/Controllers/PatientController.php:202
 * @route '/patients/lookup'
 */
lookup.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: lookup.url(options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\PatientController::lookup
 * @see app/Http/Controllers/PatientController.php:202
 * @route '/patients/lookup'
 */
const lookupForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: lookup.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::lookup
 * @see app/Http/Controllers/PatientController.php:202
 * @route '/patients/lookup'
 */
lookupForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: lookup.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::lookup
 * @see app/Http/Controllers/PatientController.php:202
 * @route '/patients/lookup'
 */
lookupForm.head = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: lookup.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'get',
});

lookup.form = lookupForm;

/**
 * @see \App\Http\Controllers\PatientController::index
 * @see app/Http/Controllers/PatientController.php:23
 * @route '/patients'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

index.definition = {
    methods: ['get', 'head'],
    url: '/patients',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\PatientController::index
 * @see app/Http/Controllers/PatientController.php:23
 * @route '/patients'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\PatientController::index
 * @see app/Http/Controllers/PatientController.php:23
 * @route '/patients'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::index
 * @see app/Http/Controllers/PatientController.php:23
 * @route '/patients'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\PatientController::index
 * @see app/Http/Controllers/PatientController.php:23
 * @route '/patients'
 */
const indexForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::index
 * @see app/Http/Controllers/PatientController.php:23
 * @route '/patients'
 */
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::index
 * @see app/Http/Controllers/PatientController.php:23
 * @route '/patients'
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
 * @see \App\Http\Controllers\PatientController::store
 * @see app/Http/Controllers/PatientController.php:79
 * @route '/patients'
 */
export const store = (
    options?: RouteQueryOptions,
): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
});

store.definition = {
    methods: ['post'],
    url: '/patients',
} satisfies RouteDefinition<['post']>;

/**
 * @see \App\Http\Controllers\PatientController::store
 * @see app/Http/Controllers/PatientController.php:79
 * @route '/patients'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\PatientController::store
 * @see app/Http/Controllers/PatientController.php:79
 * @route '/patients'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\PatientController::store
 * @see app/Http/Controllers/PatientController.php:79
 * @route '/patients'
 */
const storeForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\PatientController::store
 * @see app/Http/Controllers/PatientController.php:79
 * @route '/patients'
 */
storeForm.post = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
});

store.form = storeForm;

/**
 * @see \App\Http\Controllers\PatientController::show
 * @see app/Http/Controllers/PatientController.php:100
 * @route '/patients/{patient}'
 */
export const show = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
});

show.definition = {
    methods: ['get', 'head'],
    url: '/patients/{patient}',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\PatientController::show
 * @see app/Http/Controllers/PatientController.php:100
 * @route '/patients/{patient}'
 */
show.url = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { patient: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { patient: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            patient: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        patient:
            typeof args.patient === 'object' ? args.patient.id : args.patient,
    };

    return (
        show.definition.url
            .replace('{patient}', parsedArgs.patient.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\PatientController::show
 * @see app/Http/Controllers/PatientController.php:100
 * @route '/patients/{patient}'
 */
show.get = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::show
 * @see app/Http/Controllers/PatientController.php:100
 * @route '/patients/{patient}'
 */
show.head = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\PatientController::show
 * @see app/Http/Controllers/PatientController.php:100
 * @route '/patients/{patient}'
 */
const showForm = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::show
 * @see app/Http/Controllers/PatientController.php:100
 * @route '/patients/{patient}'
 */
showForm.get = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PatientController::show
 * @see app/Http/Controllers/PatientController.php:100
 * @route '/patients/{patient}'
 */
showForm.head = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'get',
});

show.form = showForm;

/**
 * @see \App\Http\Controllers\PatientController::update
 * @see app/Http/Controllers/PatientController.php:180
 * @route '/patients/{patient}'
 */
export const update = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

update.definition = {
    methods: ['put'],
    url: '/patients/{patient}',
} satisfies RouteDefinition<['put']>;

/**
 * @see \App\Http\Controllers\PatientController::update
 * @see app/Http/Controllers/PatientController.php:180
 * @route '/patients/{patient}'
 */
update.url = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { patient: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { patient: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            patient: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        patient:
            typeof args.patient === 'object' ? args.patient.id : args.patient,
    };

    return (
        update.definition.url
            .replace('{patient}', parsedArgs.patient.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\PatientController::update
 * @see app/Http/Controllers/PatientController.php:180
 * @route '/patients/{patient}'
 */
update.put = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
});

/**
 * @see \App\Http\Controllers\PatientController::update
 * @see app/Http/Controllers/PatientController.php:180
 * @route '/patients/{patient}'
 */
const updateForm = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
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
 * @see \App\Http\Controllers\PatientController::update
 * @see app/Http/Controllers/PatientController.php:180
 * @route '/patients/{patient}'
 */
updateForm.put = (
    args:
        | { patient: number | { id: number } }
        | [patient: number | { id: number }]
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

const patients = {
    lookup: Object.assign(lookup, lookup),
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
};

export default patients;
