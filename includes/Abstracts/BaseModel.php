<?php

namespace WeDevs\WeDocs\Abstracts;

/**
 * Base of every weDocs model.
 *
 * A model holds an id and named values and does nothing else: reading and
 * writing is the job of its data store. A model that carries only some values
 * is a partial change, and the store writes only those.
 *
 * @since WEDOCS_SINCE
 */
abstract class BaseModel {

    /**
     * Id, 0 for a model that is not stored yet.
     *
     * @var int
     */
    protected $id;

    /**
     * Values by name.
     *
     * @var array<string, mixed>
     */
    protected $data;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param int                  $id   Id, 0 for a new one.
     * @param array<string, mixed> $data Values by name.
     */
    public function __construct( int $id = 0, array $data = [] ) {
        $this->id   = $id;
        $this->data = $data;
    }

    /**
     * Get the id.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    public function get_id(): int {
        return $this->id;
    }

    /**
     * Get the values this model carries.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, mixed>
     */
    public function get_data(): array {
        return $this->data;
    }

    /**
     * Get one value.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name     Name.
     * @param mixed  $fallback Returned when the model does not carry it.
     *
     * @return mixed
     */
    public function get_prop( string $name, $fallback = null ) {
        return array_key_exists( $name, $this->data ) ? $this->data[ $name ] : $fallback;
    }
}
