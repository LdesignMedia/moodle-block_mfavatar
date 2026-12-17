# Changelog

All notable changes to this project will be documented in this file.

## 5.2.2 (2026121800)
- Generate initials for the account being edited when an administrator updates another user.

## 5.2.1 (2026121600)
- Generate initials with PHP GD and Moodle text functions. The plugin no longer bundles Carbon or other Composer packages.
- Load full name fields when the scheduled task generates initials.
- When upgrading manually, replace the plugin directory to remove the previous vendor folder.

## 5.2.0 (2026120401)
- Added a square preview and separate capture and save steps for webcam photos.
- Added photo uploads and live effects for Soft light, Warm, and Black and white.
- Extended the declared Moodle support range through Moodle 5.3 and tested on Moodle 5.3.1+.

## 5.1.1 (2026120400)
- Rebuilt bundled Composer dependencies with patched PSR-7 and Carbon versions.

## 5.1.0 (2026032100)
- Updated supported Moodle version range to 4.0 - 5.1
- Updated README to uniform LdesignMedia format
- Added SECURITY.md and CHANGELOG.md
- Updated CI workflow

## 3.11.0 (2021121500)
- Updated version for Moodle 3.11

## 3.10.0 (2020111800)
- Tested in Moodle 3.10, fixed issues
- Updated composer to use latest dependencies

## 3.9.0 (2020050900)
- Default capability set to user, fixed configuration difficulties
- Using WebRTC as default, removed Flash from project

## 3.7.0 (2019051400)
- Fixed issue in image override (thanks @matasarei)

## 3.6.0 (2018092600)
- Updated WebRTC support (thanks @eglescout)
