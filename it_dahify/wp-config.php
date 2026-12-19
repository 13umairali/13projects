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
define( 'DB_NAME', 'it_dahify' );

/** Database username */
define( 'DB_USER', 'it_dahify' );

/** Database password */
define( 'DB_PASSWORD', 'u36483648' );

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
define( 'AUTH_KEY',         '7*I@d~>L{ P9iZFQ[borAR6SJ;o]+amK[S6c:![6?XyaA8}$Wxyb!(}XM.~kn2Uv' );
define( 'SECURE_AUTH_KEY',  'qJtatj>&}lq6Y+=ku?x/n!wZpIY&/jiH>@stOk2WneA;#LDrhp`~Y2)Ffvnc`]ss' );
define( 'LOGGED_IN_KEY',    'E!d<]:0pYkfjC1i}$^]^tcl-K&#.y1wFNIqz8m{zxMih69H faP(sxPXi1yx2K;c' );
define( 'NONCE_KEY',        'QkMx{SMus!d;/nU]Zk,j: mLv K?D@!Y,yAGhXt_5#mUI5/T =$|wZE<79kx3PO5' );
define( 'AUTH_SALT',        'LwVuDKl(?4*: O}p&__uBKU0jjLtdj8`0#F&+,S#_m[i}Sc.Vry`J[;KYhB>$qbB' );
define( 'SECURE_AUTH_SALT', 'o=,G8VtX@zX!/;&w|Z1k1r WX?xXHNzQc:Af:v`~-C!Z7dHqJCAWL?HASh%=Bx%p' );
define( 'LOGGED_IN_SALT',   'e#mik!/8}h-l{y%,4X*00Gs9W]@f1+&2PShD{y_SB@A9@agT]tL2Cdf!}x6S|Z8K' );
define( 'NONCE_SALT',       'E,-$|A,1]#>A}o2{^>gfR<X[GPH-at%e>v(ldLHMDuKx$5JxVrW/S>]sZ:JVTF[e' );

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
$table_prefix = 'df_';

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
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
