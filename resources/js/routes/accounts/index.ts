import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
} from './../../wayfinder';
/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

index.definition = {
    methods: ['get', 'head'],
    url: '/accounts',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
const indexForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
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

const accounts = {
    index: Object.assign(index, index),
};

export default accounts;
