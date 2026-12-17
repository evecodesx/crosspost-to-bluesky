<?php
function wp_tempnam() {
    return empty( $GLOBALS['fail'] ) ? tempnam( sys_get_temp_dir(), 'ctb' ) : false;
}
