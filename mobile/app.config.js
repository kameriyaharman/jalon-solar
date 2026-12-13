// APP_VARIANT=warranty builds the separate "Jalon E-Warranty" app (installer / dealer warranty flow only).
module.exports = ({ config }) => {
  if (process.env.API_URL) config = { ...config, extra: { ...config.extra, apiUrl: process.env.API_URL } };
  const warranty = process.env.APP_VARIANT === 'warranty';
  if (!warranty) return { ...config, extra: { ...config.extra, variant: 'full' } };
  return {
    ...config,
    name: 'Jalon E-Warranty',
    slug: 'jalon-ewarranty',
    scheme: 'jalonwarranty',
    android: { ...config.android, package: 'com.jalonsolar.ewarranty' },
    extra: { ...config.extra, variant: 'warranty' },
  };
};
