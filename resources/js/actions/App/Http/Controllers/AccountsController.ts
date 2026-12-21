import {
    queryParams,
    type RouteQueryOptions,
    type RouteDefinition,
    type RouteFormDefinition,
} from './../../../../wayfinder';
/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
const AccountsController = (
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: AccountsController.url(options),
    method: 'get',
});

AccountsController.definition = {
    methods: ['get', 'head'],
    url: '/accounts',
} satisfies RouteDefinition<['get', 'head']>;

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
AccountsController.url = (options?: RouteQueryOptions) => {
    return AccountsController.definition.url + queryParams(options);
};

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
AccountsController.get = (
    options?: RouteQueryOptions,
): RouteDefinition<'get'> => ({
    url: AccountsController.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
AccountsController.head = (
    options?: RouteQueryOptions,
): RouteDefinition<'head'> => ({
    url: AccountsController.url(options),
    method: 'head',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
const AccountsControllerForm = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: AccountsController.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
AccountsControllerForm.get = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: AccountsController.url(options),
    method: 'get',
});

/**
 * @see \App\Http\Controllers\AccountsController::__invoke
 * @see app/Http/Controllers/AccountsController.php:26
 * @route '/accounts'
 */
AccountsControllerForm.head = (
    options?: RouteQueryOptions,
): RouteFormDefinition<'get'> => ({
    action: AccountsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        },
    }),
    method: 'get',
});

AccountsController.form = AccountsControllerForm;

export default AccountsController;
