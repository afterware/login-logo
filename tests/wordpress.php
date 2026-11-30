<?php
// Runs only in an isolated, disposable WordPress test site.
$afterware_test_file = WP_CONTENT_DIR . '/login-logo.png';
if ( file_exists( $afterware_test_file ) ) {
    throw new RuntimeException( 'Refusing to overwrite an existing logo.' );
}
$plugin = new CWS_Login_Logo_Plugin();
ob_start();
$plugin->login_head();
$before = ob_get_clean();
if ( strpos( $before, 'Login Logo plugin for WordPress' ) !== false ) {
    throw new RuntimeException( 'Logo CSS appeared without an image.' );
}
$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true );
if ( false === $png || false === file_put_contents( $afterware_test_file, $png ) ) {
    throw new RuntimeException( 'Could not create the synthetic logo.' );
}
try {
    // Use a fresh instance: upstream caches whether a logo exists per instance.
    $plugin = new CWS_Login_Logo_Plugin();
    ob_start();
    $plugin->login_head();
    $after = ob_get_clean();
    if ( strpos( $after, 'login-logo.png' ) === false || strpos( $after, 'height: 1px' ) === false ) {
        throw new RuntimeException( 'Expected logo URL and image dimensions are missing.' );
    }
    if ( strpos( $after, '.login h1 a,' ) === false || strpos( $after, '#login h1 a' ) === false ) {
        throw new RuntimeException( 'Expected upstream WordPress login selectors are missing.' );
    }
    if ( $plugin->login_headerurl() !== trailingslashit( get_bloginfo( 'url' ) ) ) {
        throw new RuntimeException( 'Login logo link did not use the site URL.' );
    }
    // Generate a simple synthetic 400x200 PNG without external dependencies.
    $chunk = static function ( $type, $data ) {
        return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
    };
    $rows = str_repeat( "\x00" . str_repeat( "\xff\xff\xff", 400 ), 200 );
    $large_png = "\x89PNG\r\n\x1a\n"
        . $chunk( 'IHDR', pack( 'NNCCCCC', 400, 200, 8, 2, 0, 0, 0 ) )
        . $chunk( 'IDAT', gzcompress( $rows ) )
        . $chunk( 'IEND', '' );
    if ( false === file_put_contents( $afterware_test_file, $large_png ) ) {
        throw new RuntimeException( 'Could not create the wide synthetic logo.' );
    }
    clearstatcache( true, $afterware_test_file );
    $plugin = new CWS_Login_Logo_Plugin();
    ob_start();
    $plugin->login_head();
    $wide = ob_get_clean();
    if ( strpos( $wide, 'height: 156px' ) === false || strpos( $wide, 'background-size: contain' ) === false ) {
        throw new RuntimeException( 'Wide logo was not proportionately scaled.' );
    }
    echo "PASS logo fallback, output, dimensions, scaling and link\n";
} finally {
    unlink( $afterware_test_file );
}
