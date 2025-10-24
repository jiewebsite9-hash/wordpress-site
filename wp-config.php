<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'wordpress' );

/** Database username */
define( 'DB_USER', 'wordpress' );

/** Database password */
define( 'DB_PASSWORD', 'wordpress' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'Z?7Z(+jJS<*n}1-d}X|4)w,Tg!1i)5a?jy/E`NU=$V7fFq|7f8Z6JT-r_-oN`=$t' );
define( 'SECURE_AUTH_KEY',  '^l?Z?bY^@KGGdwGicyuJI/zODUDGhmZZ$^C)MbKz6@H#`INbS;N~ZmaqP%o#Zg_8' );
define( 'LOGGED_IN_KEY',    'FT8)v#Z*B92h?<q.9CDx&s*mi~N]js/g:m gk-/_RSYqS:X)b#FVEa/j.q<w@#+g' );
define( 'NONCE_KEY',        'n*8BtL1(UlfOLeGiMJ GGaqw4? ko^x24L/${(Gyc2NAbGMA SVCd{NI.;H)F.My' );
define( 'AUTH_SALT',        'Z=WD&&{yJl4Q]6UPmzHE&C,jUu+ok|B/SklLDAyC`2n:a.=@F.Git*!LvUhfV;oY' );
define( 'SECURE_AUTH_SALT', 'Q|I998|c,lvI;F|w5Xl)ZKvoqB@3$WGR*Tk4]PNl?Q~9bO*ya/N=OORMk,0BSs[#' );
define( 'LOGGED_IN_SALT',   '^.-N-WifB7$5kl%D{B;;TPw:LvFh#$5n@A>Lty4c{1egw]u!(JM:dj5-l50DYV/q' );
define( 'NONCE_SALT',       'X5J{IS=$fUO(IM4FZT^K6Q<Qy)2l~/;Tl1Jlf~2@C]wwYAF9vCySOI4]zSH1VI4!' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', true );
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', true);

@ini_set('display_errors', 1);
/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
