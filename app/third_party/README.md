# third_party

`flutter_inappwebview_android` 1.1.3, copied from pub.dev, with one change in `android/build.gradle`:
`getDefaultProguardFile('proguard-android.txt')` became `getDefaultProguardFile('proguard-android-optimize.txt')`.
Android Gradle Plugin 9 stops the build on the old name. Remove this folder and the `dependency_overrides`
entry in `pubspec.yaml` once a newer plugin release fixes it.
