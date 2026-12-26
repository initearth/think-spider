import { defineConfig } from 'vitepress'

export default defineConfig({
  title: 'initearth/think-spider',
  description: 'ThinkPHP 8 搜索引擎蜘蛛访问统计组件，支持百度、Google、搜狗、Bing、神马、头条、360、Yandex',
  lang: 'zh-CN',
  base: '/think-spider/',
  lastUpdated: true,
  cleanUrls: true,
  vite: {
    resolve: {
      preserveSymlinks: true,
    },
  },

  themeConfig: {
    nav: [
      { text: '首页', link: '/' },
      { text: '指南', link: '/guide/getting-started' },
      { text: '配置参考', link: '/guide/configuration' },
      { text: 'API', link: '/guide/api' },
      { text: '常见问题', link: '/guide/faq' },
    ],

    sidebar: [
      {
        text: '开始使用',
        items: [
          { text: '快速开始', link: '/guide/getting-started' },
          { text: '安装与部署', link: '/guide/installation' },
        ],
      },
      {
        text: '核心功能',
        items: [
          { text: '统计 API', link: '/guide/api' },
          { text: '蜘蛛识别与引擎规则', link: '/guide/spiders' },
          { text: '多站点统计', link: '/guide/multi-site' },
          { text: '来源关键字与外部链接', link: '/guide/source-tracking' },
          { text: '真实性校验', link: '/guide/verification' },
          { text: '命令行工具', link: '/guide/commands' },
        ],
      },
      {
        text: '参考',
        items: [
          { text: '配置项参考', link: '/guide/configuration' },
          { text: '数据表结构', link: '/guide/database' },
          { text: '性能与容量', link: '/guide/performance' },
          { text: '常见问题', link: '/guide/faq' },
        ],
      },
    ],

    search: {
      provider: 'local',
    },

    docFooter: {
      prev: '上一页',
      next: '下一页',
    },

    outline: {
      level: [2, 3],
      label: '本页目录',
    },

    lastUpdated: {
      text: '最后更新于',
      formatOptions: {
        dateStyle: 'medium',
        timeStyle: 'short',
      },
    },

    footer: {
      message: '基于 MIT 协议发布',
      copyright: 'Copyright © initearth',
    },

    socialLinks: [
      { icon: 'github', link: 'https://github.com/initearth/think-spider' },
    ],
  },
})
