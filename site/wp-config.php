<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'mediapolka' );

/** Database username */
define( 'DB_USER', 'mediapolka' );

/** Database password */
define( 'DB_PASSWORD', 'MediaPolka2026!' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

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
define( 'AUTH_KEY',          'Uec5P9An()a-dHBn=JAJ> x~q;>vu2f4vJ{8m{,6(Ats)+9+OE,Js,DyI/`0(u%9' );
define( 'SECURE_AUTH_KEY',   'SfG(1u643HnveTGmP^CA>`o6@er7.|aO-Q1ug?|N5.8?.|{)K=`WKI>^P[al&0hI' );
define( 'LOGGED_IN_KEY',     'RFpilH=8/dE|.  2Q~3euy{cfY9i~_ir=>ixyT=6S:`n,-d]oyWGoS!<?mFXN`{o' );
define( 'NONCE_KEY',         '1BiQG/$h&6z<w}m_kv+H3A;+CXOY*q6Ut0J8Ut]xW(OdBSA2~V(gaY 4S@Qpua/B' );
define( 'AUTH_SALT',         '% 5Ezn6DH&AsU8~5E)yoVn>v,,NL@T*`lyZ% &Mx59MlP;;f.DXW>&doZwd8F@^.' );
define( 'SECURE_AUTH_SALT',  '%D-.`ZN&N)-[nJ+7J)Vyy3gV)>YB&^F+QSV]bTTFxr()+6`SxNr5=~G8D]eHjF;&' );
define( 'LOGGED_IN_SALT',    'JV|u74T!avc@EnobOt=-+ym>Us/)G:7,Iw&:|xU*,4rm~LiZG0C6Fq$4>SOt=]gp' );
define( 'NONCE_SALT',        'ITnP8m37M8Hz[A+Hj@{p8;rQa]r6N_8_GQKq@/;8oIMBQ:V> 7$IP8GwG.}@T.Dp' );
define( 'WP_CACHE_KEY_SALT', '6xO=@-:H0[V`=MNhS{,2nm`LOIH|u@S`N_i`F9W)d<V|9=d302yg#uu;ds*fl5$f' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';

/* Add any custom values between this line and the "stop editing" line. */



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
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
