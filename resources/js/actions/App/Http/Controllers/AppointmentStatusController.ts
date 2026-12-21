import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
    applyUrlDefaults,
} from './../../../../wayfinder';
/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
const AppointmentStatusController = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'patch'> => ({
    url: AppointmentStatusController.url(args, options),
    method: 'patch',
});

AppointmentStatusController.definition = {
    methods: ['patch'],
    url: '/appointments/{appointment}/status',
} satisfies RouteDefinition<['patch']>;

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
AppointmentStatusController.url = (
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
        AppointmentStatusController.definition.url
            .replace('{appointment}', parsedArgs.appointment.toString())
            .replace(/\/+$/, '') + queryParams(options)
    );
};

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
AppointmentStatusController.patch = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteDefinition<'patch'> => ({
    url: AppointmentStatusController.url(args, options),
    method: 'patch',
});

/**
 * @see \App\Http\Controllers\AppointmentStatusController::__invoke
 * @see app/Http/Controllers/AppointmentStatusController.php:15
 * @route '/appointments/{appointment}/status'
 */
const AppointmentStatusControllerForm = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: AppointmentStatusController.url(args, {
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
AppointmentStatusControllerForm.patch = (
    args:
        | { appointment: number | { id: number } }
        | [appointment: number | { id: number }]
        | number
        | { id: number },
    options?: RouteQueryOptions,
): RouteFormDefinition<'post'> => ({
    action: AppointmentStatusController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'post',
});

AppointmentStatusController.form = AppointmentStatusControllerForm;

export default AppointmentStatusController;
