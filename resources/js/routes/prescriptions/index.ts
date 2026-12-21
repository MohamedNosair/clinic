import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../wayfinder';
/**
 * @see \App\Http\Controllers\PrescriptionController::save
 * @see app/Http/Controllers/PrescriptionController.php:18
 * @route '/records/{record}/prescription'
 */
export const save = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: save.url(args, options),
    method: 'put',
});

save.definition = {
    methods: ['put'],
    url: '/records/{record}/prescription',
} satisfies RouteDefinition<['put']>;

/**
 * @see \App\Http\Controllers\PrescriptionController::save
 * @see app/Http/Controllers/PrescriptionController.php:18
 * @route '/records/{record}/prescription'
 */
save.url = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { record: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { record: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            record: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        record: typeof args.record === 'object' ? args.record.id : args.record,
    };

    return (
        save.definition.url
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\PrescriptionController::save
 * @see app/Http/Controllers/PrescriptionController.php:18
 * @route '/records/{record}/prescription'
 */
save.put = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'put'> => ({
    url: save.url(args, options),
    method: 'put',
});

/**
 * @see \App\Http\Controllers\PrescriptionController::save
 * @see app/Http/Controllers/PrescriptionController.php:18
 * @route '/records/{record}/prescription'
 */
const saveForm = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: save.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

/**
 * @see \App\Http\Controllers\PrescriptionController::save
 * @see app/Http/Controllers/PrescriptionController.php:18
 * @route '/records/{record}/prescription'
 */
saveForm.put = (
    args:
        | { record: number | { id: number } }
        | [record: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: save.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

save.form = saveForm;

/**
 * @see \App\Http\Controllers\PrescriptionController::show
 * @see app/Http/Controllers/PrescriptionController.php:59
 * @route '/prescriptions/{prescription}'
 */
export const show = (
    args:
        | { prescription: number | { id: number } }
        | [prescription: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
});

show.definition = {
    methods: ['get', 'head'],
    url: '/prescriptions/{prescription}',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\PrescriptionController::show
 * @see app/Http/Controllers/PrescriptionController.php:59
 * @route '/prescriptions/{prescription}'
 */
show.url = (
    args:
        | { prescription: number | { id: number } }
        | [prescription: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { prescription: args };
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { prescription: args.id };
    }

    if (Array.isArray(args)) {
        args = {
            prescription: args[0],
        };
    }

    args = applyUrlDefaults(args);

    const parsedArgs = {
        prescription:
            typeof args.prescription === 'object'
                ? args.prescription.id
                : args.prescription,
    };

    return (
        show.definition.url
            .replace('{prescription}', parsedArgs.prescription.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\PrescriptionController::show
 * @see app/Http/Controllers/PrescriptionController.php:59
 * @route '/prescriptions/{prescription}'
 */
show.get = (
    args:
        | { prescription: number | { id: number } }
        | [prescription: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PrescriptionController::show
 * @see app/Http/Controllers/PrescriptionController.php:59
 * @route '/prescriptions/{prescription}'
 */
show.head = (
    args:
        | { prescription: number | { id: number } }
        | [prescription: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\PrescriptionController::show
 * @see app/Http/Controllers/PrescriptionController.php:59
 * @route '/prescriptions/{prescription}'
 */
const showForm = (
    args:
        | { prescription: number | { id: number } }
        | [prescription: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PrescriptionController::show
 * @see app/Http/Controllers/PrescriptionController.php:59
 * @route '/prescriptions/{prescription}'
 */
showForm.get = (
    args:
        | { prescription: number | { id: number } }
        | [prescription: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\PrescriptionController::show
 * @see app/Http/Controllers/PrescriptionController.php:59
 * @route '/prescriptions/{prescription}'
 */
showForm.head = (
    args:
        | { prescription: number | { id: number } }
        | [prescription: number | { id: number }]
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

const prescriptions = {
    save: Object.assign(save, save),
    show: Object.assign(show, show),
};

export default prescriptions;
