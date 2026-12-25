<?php

namespace WeDevs\WeDocs\Services\Ai;

use WeDevs\WeDocs\Core\Plugin;
use WeDevs\WeDocs\Stores\SettingsStore;

/**
 * The images an author adds to a prompt. A feature of weDocs Pro.
 *
 * @since WEDOCS_SINCE
 */
class Images {

    /**
     * Types every provider reads. No SVG: it can hold script.
     *
     * @var string[]
     */
    const TYPES = [ 'image/png', 'image/jpeg', 'image/webp' ];

    /**
     * Longest side in pixels. A small file can unpack to a huge picture.
     *
     * @var int
     */
    const MAX_SIDE = 10000;

    /**
     * Settings store.
     *
     * @var SettingsStore
     */
    private $settings;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param SettingsStore $settings Settings store.
     */
    public function __construct( SettingsStore $settings ) {
        $this->settings = $settings;
    }

    /**
     * Whether images can be used on this site.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function are_available(): bool {
        return Plugin::instance()->is_pro_exists();
    }

    /**
     * Put an uploaded image into the media library.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $file File of the request, as in $_FILES.
     *
     * @return array{id: int, url: string, width: int, height: int, low_resolution: bool}|\WP_Error
     */
    public function upload( array $file ) {
        $path   = $file['tmp_name'] ?? '';
        $name   = $file['name'] ?? '';
        $max_kb = $this->max_kb();

        // PHP keeps no file that is over its own limit.
        if ( UPLOAD_ERR_INI_SIZE === ( $file['error'] ?? UPLOAD_ERR_OK ) ) {
            return $this->too_large( $max_kb );
        }

        // Several files under one name arrive as lists.
        if ( ! is_string( $path ) || ! is_string( $name ) || ! is_file( $path ) ) {
            return new \WP_Error( 'wedocs_no_image', __( 'No image file provided.', 'wedocs' ), [ 'status' => 400 ] );
        }

        if ( filesize( $path ) > $max_kb * KB_IN_BYTES ) {
            return $this->too_large( $max_kb );
        }

        // The name has to fit an allowed type as well: the web server goes by it.
        if ( '' === $this->type( $path ) || ! in_array( wp_check_filetype_and_ext( $path, $name )['type'], self::TYPES, true ) ) {
            return new \WP_Error( 'wedocs_invalid_file_type', __( 'Only PNG, JPG, and WEBP images are allowed.', 'wedocs' ), [ 'status' => 400 ] );
        }

        if ( max( array_slice( wp_getimagesize( $path ), 0, 2 ) ) > self::MAX_SIDE ) {
            return new \WP_Error( 'wedocs_image_too_large', __( 'Image dimensions are too large. Maximum 10000x10000 pixels.', 'wedocs' ), [ 'status' => 400 ] );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $file['name'] = uniqid( 'wedocs-ai-', true ) . '-' . sanitize_file_name( basename( $name ) );
        $stored       = wp_handle_upload( $file, [ 'test_form' => false ] );

        if ( isset( $stored['error'] ) ) {
            return new \WP_Error( 'wedocs_upload_failed', $stored['error'], [ 'status' => 400 ] );
        }

        $id = wp_insert_attachment(
            [
                'post_mime_type' => $stored['type'],
                'guid'           => $stored['url'],
                'post_title'     => pathinfo( $file['name'], PATHINFO_FILENAME ),
            ],
            $stored['file'],
            0,
            true
        );

        if ( is_wp_error( $id ) ) {
            wp_delete_file( $stored['file'] );

            return new \WP_Error( 'wedocs_upload_failed', __( 'The image could not be saved. Please try again.', 'wedocs' ), [ 'status' => 500 ] );
        }

        $size = wp_generate_attachment_metadata( $id, $stored['file'] );

        wp_update_attachment_metadata( $id, $size );

        $width  = (int) ( $size['width'] ?? 0 );
        $height = (int) ( $size['height'] ?? 0 );

        return [
            'id'             => $id,
            'url'            => (string) wp_get_attachment_url( $id ),
            'width'          => $width,
            'height'         => $height,
            'low_resolution' => $width < 600 || $height < 600,
        ];
    }

    /**
     * Read images from the media library for a prompt.
     *
     * The provider gets the file itself, so a user can only send images of
     * their own; an administrator can send every image.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Attachment IDs.
     *
     * @return array<int, array{type: string, data: string}>|\WP_Error Base64 data.
     */
    public function load( array $ids ) {
        $images = [];

        foreach ( $ids as $id ) {
            if ( ! wp_attachment_is_image( $id ) ) {
                return $this->unusable( $id );
            }

            if ( (int) get_post_field( 'post_author', $id ) !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) {
                return new \WP_Error(
                    'wedocs_attachment_permission_denied',
                    /* translators: %d: attachment ID */
                    sprintf( __( 'You do not have permission to analyze attachment ID %d.', 'wedocs' ), $id ),
                    [ 'status' => 403 ]
                );
            }

            $path    = realpath( (string) get_attached_file( $id ) );
            $uploads = realpath( wp_get_upload_dir()['basedir'] );
            $type    = $path && $uploads && str_starts_with( $path, $uploads . DIRECTORY_SEPARATOR ) ? $this->type( $path ) : '';

            if ( '' === $type ) {
                return $this->unusable( $id );
            }

            $images[] = [
                'type' => $type,
                'data' => base64_encode( file_get_contents( $path ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The providers take images in base64, and this is a local file.
            ];
        }

        return $images;
    }

    /**
     * Type of an image by its content.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $path Path of the file.
     *
     * @return string Empty for a file that is no image of an allowed type.
     */
    private function type( string $path ): string {
        $type = is_file( $path ) ? ( wp_getimagesize( $path )['mime'] ?? '' ) : '';

        // Two libraries have to agree, where the second one is there.
        if ( class_exists( 'finfo' ) && '' !== $type && ( new \finfo( FILEINFO_MIME_TYPE ) )->file( $path ) !== $type ) {
            return '';
        }

        return in_array( $type, self::TYPES, true ) ? $type : '';
    }

    /**
     * Largest file in kilobytes: the setting, between 100 KB and 5 MB.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    private function max_kb(): int {
        $size = $this->settings->all()['ai']['image_analysis']['max_size'] ?? 1024;

        return max( 100, min( 5120, absint( $size ) ) );
    }

    /**
     * The error for a file that is over the limit.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $max_kb Limit in kilobytes.
     *
     * @return \WP_Error
     */
    private function too_large( int $max_kb ): \WP_Error {
        return new \WP_Error(
            'wedocs_file_too_large',
            sprintf(
                /* translators: %s: Maximum file size in MB or KB */
                __( 'Image must be under %s.', 'wedocs' ),
                $max_kb >= 1024 ? number_format( $max_kb / 1024, 1 ) . 'MB' : $max_kb . 'KB'
            ),
            [ 'status' => 400 ]
        );
    }

    /**
     * The error for an attachment that cannot go to a provider.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Attachment ID.
     *
     * @return \WP_Error
     */
    private function unusable( int $id ): \WP_Error {
        return new \WP_Error(
            'wedocs_invalid_attachment',
            /* translators: %d: attachment ID */
            sprintf( __( 'Attachment ID %d is not a valid image or does not exist.', 'wedocs' ), $id ),
            [ 'status' => 400 ]
        );
    }
}
