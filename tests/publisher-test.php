<?php
namespace CTB\Core {
    class Options { function get( $key, $default ) { return $default; } }
    class Logger { function __call( $method, $args ) {} }
}
namespace CTB\Api {
    class PostCreator {
        public array $calls = [];
        function create_from_post( $post, $blacksky ) {
            $this->calls[] = $blacksky;
            return match ( $post->ID ) {
                1 => throw new \Error( 'private diagnostic' ),
                2 => new \WP_Error(),
                default => [ 'uri' => 'at://test', 'cid' => 'cid' ],
            };
        }
    }
}
namespace {
    require __DIR__ . '/../includes/Core/Publisher.php';
    class WP_Error { function get_error_message() { return 'failure'; } }
    class WP_Post {
        public $post_password = '', $post_status = 'publish', $post_type = 'post', $post_title = '', $post_excerpt = '';
        function __construct( public int $ID, public string $post_content = '' ) {}
    }
    function check( $ok, $message ) {
        if ( ! $ok ) throw new RuntimeException( $message );
    }
    function is_wp_error( $value ) { return $value instanceof WP_Error; }
    function get_post_meta( $id, $key ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
    function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][ $id ][ $key ] = $value; }
    function add_post_meta( $id, $key, $value, $unique ) {
        if ( $unique && get_post_meta( $id, $key ) ) return false;
        update_post_meta( $id, $key, $value );
        return true;
    }
    function delete_post_meta( $id, $key ) { unset( $GLOBALS['meta'][ $id ][ $key ] ); }

    $creator = new CTB\Api\PostCreator();
    $publisher = new CTB\Core\Publisher( $creator, new CTB\Core\Options(), new CTB\Core\Logger() );
    $lock = '_ctb_crosspost_in_progress';
    $meta[5][ $lock ] = 1;
    $meta[6]['_ctb_skip_crosspost'] = 1;
    $meta[7]['_ctb_bluesky_uri'] = 'existing';
    $meta[8]['activitypub_content_visibility'] = 'quiet-public';
    $meta[9]['activitypub_content_visibility'] = 'local';
    foreach ( range( 1, 10 ) as $id ) {
        $post = new WP_Post( $id, 3 === $id ? '#blacksky' : '' );
        if ( 10 === $id ) $post->post_password = 'protected';
        $publisher->maybe_crosspost( 'publish', 'draft', $post );
        $publisher->maybe_crosspost_publish_hook( $id, $post, 'draft' );
        check( (bool) get_post_meta( $id, $lock ) === ( 5 === $id ), 'lock ownership' );
    }
    check( $creator->calls === [ false, false, true, false ], 'skip and duplicate guards' );
    check( ! empty( $meta[1]['_ctb_last_error'] ) && ! str_contains( $meta[1]['_ctb_last_error'], 'private' ), 'safe error' );
    check( $meta[2]['_ctb_last_error'] === 'failure', 'WP_Error' );
    check( isset( $meta[3]['_ctb_blacksky_uri'], $meta[4]['_ctb_bluesky_uri'] ) && ! isset( $meta[3]['_ctb_bluesky_uri'] ), 'routes' );
    echo "Publisher passed\n";
}
