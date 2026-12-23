# 🔍 Meta Viewer

## What is Meta Viewer?

Meta Viewer is a helpful WordPress plugin that displays metadata for various WooCommerce orders, subscriptions and products as well as other WordPress post types directly in the edit screen. It makes debugging, development, and data exploration easier by showing what's happening behind the scenes.

## ✨ Features

- 📋 Displays metadata for multiple object types:

  - WooCommerce orders and subscriptions
  - WooCommerce products and variations
  - WooCommerce coupons
  - WordPress posts and pages
  - AutomateWoo workflows

- 🔄 Full compatibility with WooCommerce HPOS (High-Performance Order Storage)
- 🧩 Organized, structured display of metadata in collapsible sections
- 🛠️ Simple, clean interface that fits seamlessly into the WordPress admin
- 💻 Developer-friendly output format for easy reading and debugging

## 📸 Screenshots

![Meta Viewer Screenshot](screenshot.webp)

## 🚀 Use Cases

- **Developers**: Debug issues by seeing all available metadata
- **Store Managers**: Inspect order and subscription metadata to understand customer data
- **Support Teams**: Quickly identify the source of data-related problems
- **Data Migration**: Verify data integrity after migrations or updates

## 🔧 Installation

1. Upload the `meta-viewer` folder to your `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to any supported edit screen (post, page, order, product, etc.)
4. Scroll down to see the "Meta Viewer" box displaying all metadata

## 🧪 Development

Create an empty MySQL database named `meta_viewer_test`. Each test run deletes everything in it. Set `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` or `WP_TESTS_DB_HOST` if yours differ from `root`, no password and `localhost`.

```
composer install
bash tests/bin/install.sh
composer test
composer lint
```

To test other versions, pass them to the install script: `bash tests/bin/install.sh 7.0 11.2.0`.

To release, update the version in `meta-viewer.php` and publish a GitHub release with the same version as its tag. The release workflow attaches `meta-viewer.zip`.

## 🤝 Contributing

Contributions are welcome! Feel free to submit pull requests or open issues to improve the plugin.

## 📄 License

This plugin is licensed under the [GNU General Public License v3.0](http://www.gnu.org/licenses/gpl-3.0.html).

---

📦 Developed by [Universal Yums](https://www.universalyums.com)
