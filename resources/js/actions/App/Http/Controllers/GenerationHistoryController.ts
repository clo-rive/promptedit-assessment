import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\GenerationHistoryController::index
 * @see app/Http/Controllers/GenerationHistoryController.php:10
 * @route '/generations'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/generations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GenerationHistoryController::index
 * @see app/Http/Controllers/GenerationHistoryController.php:10
 * @route '/generations'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GenerationHistoryController::index
 * @see app/Http/Controllers/GenerationHistoryController.php:10
 * @route '/generations'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\GenerationHistoryController::index
 * @see app/Http/Controllers/GenerationHistoryController.php:10
 * @route '/generations'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\GenerationHistoryController::index
 * @see app/Http/Controllers/GenerationHistoryController.php:10
 * @route '/generations'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\GenerationHistoryController::index
 * @see app/Http/Controllers/GenerationHistoryController.php:10
 * @route '/generations'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\GenerationHistoryController::index
 * @see app/Http/Controllers/GenerationHistoryController.php:10
 * @route '/generations'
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
const GenerationHistoryController = { index }

export default GenerationHistoryController