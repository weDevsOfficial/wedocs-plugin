<?php

namespace WeDevs\WeDocs\Contracts;

use WeDevs\WeDocs\Abstracts\BaseModel;

/**
 * What every data store of a model can do.
 *
 * A store is the only code that touches WP_Query, meta, options or $wpdb. It
 * asks no permission: its callers did.
 *
 * @since WEDOCS_SINCE
 */
interface DataStoreInterface {

    /**
     * Get one model.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Id.
     *
     * @return BaseModel|null Null when there is none with this id.
     */
    public function find( int $id ): ?BaseModel;

    /**
     * Store a new model.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Model.
     *
     * @return int|\WP_Error Its id.
     */
    public function create( BaseModel $model ): int|\WP_Error;

    /**
     * Write the values a model carries.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Model with an id.
     *
     * @return int|\WP_Error Its id.
     */
    public function update( BaseModel $model ): int|\WP_Error;

    /**
     * Delete for good.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Id.
     *
     * @return bool Whether something was deleted.
     */
    public function delete( int $id ): bool;

    /**
     * Get one page of models.
     *
     * @since WEDOCS_SINCE
     *
     * @param array<string, mixed> $args Filters, `page` and `per_page`.
     *
     * @return array{items: BaseModel[], total: int} The page, and how many there are on all pages.
     */
    public function query( array $args ): array;
}
