const webpackConfig = require('@nextcloud/webpack-vue-config')
const { merge } = require('webpack-merge')

module.exports = merge(webpackConfig, {
	output: {
		uniqueName: 'hrm',
		filename: 'hrm.js',
		chunkFilename: 'hrm-[name].js?v=[contenthash]',
		clean: {
			keep: /helper\.js|function\.js|.*\.(jpg|jpeg|png|svg|gif)$/,
		},
	},
})
