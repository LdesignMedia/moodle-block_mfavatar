## Webcam Snapshot for Moodle

[![CI Status](https://github.com/LdesignMedia/moodle-block_mfavatar/workflows/ci/badge.svg)](https://github.com/LdesignMedia/moodle-block_mfavatar/actions/workflows/ci.yml)

A Moodle block that lets users take a webcam photo or choose one from their device, then preview the automatic square crop before saving it as their profile picture. Administrators can also enable automatic avatars based on users' initials.

## Author
<img src="https://ldesignmedia.nl/themes/ldesignmedia/assets/images/logo/logo.svg" alt="ldesignmedia" height="70px">

* Author: Luuk Verhoeven, [ldesignmedia.nl](https://ldesignmedia.nl/)
* Moodle 4.0–5.3
* Supports PHP: 8.1+
* Version 5.2.0 tested on Moodle 5.3.1+ with PHP 8.3.

![Moodle400](https://img.shields.io/badge/moodle-4.0-F98012.svg?logo=moodle)
![Moodle401](https://img.shields.io/badge/moodle-4.1-F98012.svg?logo=moodle)
![Moodle402](https://img.shields.io/badge/moodle-4.2-F98012.svg?logo=moodle)
![Moodle403](https://img.shields.io/badge/moodle-4.3-F98012.svg?logo=moodle)
![Moodle404](https://img.shields.io/badge/moodle-4.4-F98012.svg?logo=moodle)
![Moodle405](https://img.shields.io/badge/moodle-4.5-F98012.svg?logo=moodle)
![Moodle500](https://img.shields.io/badge/moodle-5.0-F98012.svg?logo=moodle)
![Moodle501](https://img.shields.io/badge/moodle-5.1-F98012.svg?logo=moodle)
![Moodle502](https://img.shields.io/badge/moodle-5.2-F98012.svg?logo=moodle)
![Moodle503](https://img.shields.io/badge/moodle-5.3-F98012.svg?logo=moodle)

![PHP81](https://img.shields.io/badge/PHP-8.1-777BB4.svg?logo=php)
![PHP82](https://img.shields.io/badge/PHP-8.2-777BB4.svg?logo=php)

## Changing your profile picture

1. Select **Change profile picture** in the Webcam Snapshot block.
2. Select **Turn on camera**, allow camera access, and select **Take photo**. You can also select **Choose a photo** and pick a JPG, PNG, or WebP file up to 10 MB.
3. Check the square preview. Choose **Soft light**, **Warm**, or **Black and white** while the camera is live or after taking or choosing a photo. Select **Original** to remove the effect.
4. Select **Save profile picture** to apply the crop and effect to your Moodle profile.

Camera access requires HTTPS or localhost. Moodle must allow users to change their own profile pictures.

## Installation

For manual upgrades, replace the old plugin directory so obsolete dependencies are removed.

1. Extract the plugin into `blocks/mfavatar` under Moodle's web root, alongside the other blocks. For installations with a `public` directory, use `public/blocks/mfavatar`.
2. Sign in as an administrator and go to **Site administration → Notifications** to complete the installation or upgrade.
3. Add the **Mfreak Avatar** block to a dashboard or another page that supports blocks. To generate avatars from users' initials, enable **Initials avatars** in the block settings.

## Security

If you discover any security related issues, please email [luuk@ldesignmedia.nl](mailto:luuk@ldesignmedia.nl) instead of using the issue tracker.

## License

The GNU GENERAL PUBLIC LICENSE. Please see [License File](LICENSE) for more information.

## Contributing

Contributions are welcome and will be fully credited. We accept contributions via Pull Requests on Github.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for a full list of changes.

## Publishing to Moodle Marketplace

Publish a GitHub Release with a tag such as `v5.2.0` that matches `$plugin->release` in `version.php`. The tagged commit must be on `master` and have passing CI from a push to `master`. GitHub Actions uses the release notes and submits the tagged package to Moodle Marketplace.

Set the repository Actions secret `MOODLE_MARKETPLACE_TOKEN` to an API token from a maintainer’s Moodle Marketplace account. If submission fails before creating a Marketplace version, run **Release to Moodle Marketplace** manually with the same tag. Check the listing for the build number before retrying an ambiguous submission. [Marketplace account settings](https://marketplace.moodle.com/account/security)
