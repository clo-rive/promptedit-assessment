import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\GenerationController::estimate
 * @see app/Http/Controllers/GenerationController.php:74
 * @route '/generations/estimate'
 */
export const estimate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: estimate.url(options),
    method: 'get',
})

estimate.definition = {
    methods: ["get","head"],
    url: '/generations/estimate',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GenerationController::estimate
 * @see app/Http/Controllers/GenerationController.php:74
 * @route '/generations/estimate'
 */
estimate.url = (options?: RouteQueryOptions) => {
    return estimate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GenerationController::estimate
 * @see app/Http/Controllers/GenerationController.php:74
 * @route '/generations/estimate'
 */
estimate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: estimate.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\GenerationController::estimate
 * @see app/Http/Controllers/GenerationController.php:74
 * @route '/generations/estimate'
 */
estimate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: estimate.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\GenerationController::estimate
 * @see app/Http/Controllers/GenerationController.php:74
 * @route '/generations/estimate'
 */
    const estimateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: estimate.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\GenerationController::estimate
 * @see app/Http/Controllers/GenerationController.php:74
 * @route '/generations/estimate'
 */
        estimateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: estimate.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\GenerationController::estimate
 * @see app/Http/Controllers/GenerationController.php:74
 * @route '/generations/estimate'
 */
        estimateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: estimate.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    estimate.form = estimateForm
/**
* @see \App\Http\Controllers\GenerationController::status
 * @see app/Http/Controllers/GenerationController.php:57
 * @route '/generations/{uuid}/status'
 */
export const status = (args: { uuid: string | number } | [uuid: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status.url(args, options),
    method: 'get',
})

status.definition = {
    methods: ["get","head"],
    url: '/generations/{uuid}/status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GenerationController::status
 * @see app/Http/Controllers/GenerationController.php:57
 * @route '/generations/{uuid}/status'
 */
status.url = (args: { uuid: string | number } | [uuid: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { uuid: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    uuid: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        uuid: args.uuid,
                }

    return status.definition.url
            .replace('{uuid}', parsedArgs.uuid.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GenerationController::status
 * @see app/Http/Controllers/GenerationController.php:57
 * @route '/generations/{uuid}/status'
 */
status.get = (args: { uuid: string | number } | [uuid: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\GenerationController::status
 * @see app/Http/Controllers/GenerationController.php:57
 * @route '/generations/{uuid}/status'
 */
status.head = (args: { uuid: string | number } | [uuid: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: status.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\GenerationController::status
 * @see app/Http/Controllers/GenerationController.php:57
 * @route '/generations/{uuid}/status'
 */
    const statusForm = (args: { uuid: string | number } | [uuid: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: status.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\GenerationController::status
 * @see app/Http/Controllers/GenerationController.php:57
 * @route '/generations/{uuid}/status'
 */
        statusForm.get = (args: { uuid: string | number } | [uuid: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: status.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\GenerationController::status
 * @see app/Http/Controllers/GenerationController.php:57
 * @route '/generations/{uuid}/status'
 */
        statusForm.head = (args: { uuid: string | number } | [uuid: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: status.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    status.form = statusForm
/**
* @see \App\Http\Controllers\GenerationController::index
 * @see app/Http/Controllers/GenerationController.php:20
 * @route '/generations/create'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/generations/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GenerationController::index
 * @see app/Http/Controllers/GenerationController.php:20
 * @route '/generations/create'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GenerationController::index
 * @see app/Http/Controllers/GenerationController.php:20
 * @route '/generations/create'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\GenerationController::index
 * @see app/Http/Controllers/GenerationController.php:20
 * @route '/generations/create'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\GenerationController::index
 * @see app/Http/Controllers/GenerationController.php:20
 * @route '/generations/create'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\GenerationController::index
 * @see app/Http/Controllers/GenerationController.php:20
 * @route '/generations/create'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\GenerationController::index
 * @see app/Http/Controllers/GenerationController.php:20
 * @route '/generations/create'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
/**
* @see \App\Http\Controllers\GenerationController::store
 * @see app/Http/Controllers/GenerationController.php:29
 * @route '/generations'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/generations',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GenerationController::store
 * @see app/Http/Controllers/GenerationController.php:29
 * @route '/generations'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GenerationController::store
 * @see app/Http/Controllers/GenerationController.php:29
 * @route '/generations'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\GenerationController::store
 * @see app/Http/Controllers/GenerationController.php:29
 * @route '/generations'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\GenerationController::store
 * @see app/Http/Controllers/GenerationController.php:29
 * @route '/generations'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
const GenerationController = { estimate, status, index, store }

export default GenerationController