<?php
define( 'ABSPATH', __DIR__ . '/fixtures/' );
function wp_remote_get() { return 'media'; }
function wp_remote_retrieve_body( $response ) { return $response; }
function is_wp_error() { return false; }
$name = $argv[1] ?? 'ImageUploader';
if ( ! in_array( $name, [ 'ImageUploader', 'VideoUploader' ], true ) ) exit( 1 );
require __DIR__ . "/../includes/Api/$name.php";
$class = new ReflectionClass( "CTB\\Api\\$name" );
$download = $class->getMethod( 'download_to_temp' );
$download->setAccessible( true );
$obj = $class->newInstanceWithoutConstructor();
$file = $download->invoke( $obj, 'https://example.org/media' );
if ( ! $file || file_get_contents( $file ) !== 'media' ) exit( 1 );
unlink( $file );
$fail = true;
if ( null !== $download->invoke( $obj, 'https://example.org/media' ) ) exit( 1 );
echo "$name passed\n";
