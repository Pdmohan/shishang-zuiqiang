#!/usr/bin/env bash
# 一键打包 APK。用法：bash build.sh
set -e

cd "$(dirname "$0")"

# 指向本机已装好的便携版工具链（都在 D 盘，不占 C 盘）
export JAVA_HOME="${JAVA_HOME:-D:/下载/_cache/jdk/jdk-17.0.21.1+2}"
export ANDROID_HOME="${ANDROID_HOME:-D:/Android/Sdk}"
export ANDROID_SDK_ROOT="$ANDROID_HOME"
export GRADLE_USER_HOME="${GRADLE_USER_HOME:-D:/下载/_cache/gradle-home}"

if [ ! -x "$ANDROID_HOME/platform-tools/adb.exe" ] && [ ! -x "$ANDROID_HOME/platform-tools/adb" ]; then
  echo "找不到 Android SDK，请先设置 ANDROID_HOME"
  exit 1
fi

echo "JDK:     $JAVA_HOME"
echo "SDK:     $ANDROID_HOME"
echo "缓存:    $GRADLE_USER_HOME"
echo

./gradlew assembleDebug --console=plain

mkdir -p dist
cp build/app/outputs/apk/debug/app-debug.apk dist/shishang-1.0.0-debug.apk

echo
echo "打包完成: clients/android/dist/shishang-1.0.0-debug.apk"
ls -lh dist/shishang-1.0.0-debug.apk
