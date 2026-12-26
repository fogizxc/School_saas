import type { ConfigContext, ExpoConfig } from 'expo/config';

export default ({ config }: ConfigContext): ExpoConfig => {
  const androidPackage = (process.env.EXPO_PUBLIC_ANDROID_PACKAGE || 'com.lumoracluster.schoolerp').trim();
  const iosBundleId = (process.env.EXPO_PUBLIC_IOS_BUNDLE_ID || 'com.lumoracluster.schoolerp').trim();
  const versionCode = Number(process.env.EXPO_PUBLIC_ANDROID_VERSION_CODE || config.android?.versionCode || 1);
  const buildNumber = String(process.env.EXPO_PUBLIC_IOS_BUILD_NUMBER || config.ios?.buildNumber || '1');

  return {
    ...config,
    name: (process.env.EXPO_PUBLIC_APP_NAME || config.name || 'Lumora School ERP').trim(),
    slug: config.slug || 'lumora-school-erp',
    version: (process.env.EXPO_PUBLIC_APP_VERSION || config.version || '1.0.0').trim(),
    ios: {
      ...config.ios,
      bundleIdentifier: iosBundleId,
      buildNumber,
      infoPlist: {
        ...(config.ios?.infoPlist ?? {}),
        ITSAppUsesNonExemptEncryption: false,
      },
    },
    android: {
      ...config.android,
      package: androidPackage,
      versionCode: Number.isFinite(versionCode) && versionCode > 0 ? versionCode : 1,
    },
    extra: {
      apiUrl: process.env.EXPO_PUBLIC_API_URL || '',
      reverbKey: process.env.EXPO_PUBLIC_REVERB_APP_KEY || '',
      reverbHost: process.env.EXPO_PUBLIC_REVERB_HOST || '',
    },
  };
};
