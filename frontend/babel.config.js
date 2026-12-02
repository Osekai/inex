module.exports = {
  presets: [
    "@babel/preset-env",
    "@babel/preset-flow"
  ],
  plugins: [
    ["@lingui/babel-plugin-lingui-macro", {"descriptorFields": "message"}]
  ],
  ignore: ["src/js/ui/easyselector.js"] // this casuses errors across all anthera-based codebases. i don't know why :)
};
