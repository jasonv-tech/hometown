// The OpenAPI theme ships CommonJS; "unambiguous" keeps Babel from turning those files into ES modules,
// which left `exports` undefined in the browser and the reference schemas blank.
module.exports = {
  presets: [require.resolve('@docusaurus/core/lib/babel/preset')],
  sourceType: 'unambiguous',
};
