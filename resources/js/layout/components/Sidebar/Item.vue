<script>
export default {
  name: 'MenuItem',
  functional: true,
  props: {
    icon: {
      type: String,
      default: '',
    },
    title: {
      type: String,
      default: '',
    },
  },
  render(h, context) {
    const { icon, title } = context.props;
    const vnodes = [];

    if (icon && icon.startsWith('el-')) {
      vnodes.push(h('i', { class: icon }));
    } else {
      vnodes.push(h('svg-icon', { props: { iconClass: icon } }));
    }

    if (title) {
      vnodes.push(h('span', { slot: 'title' }, [title]));
    }
    return vnodes;
  },
};
</script>

<style lang="scss" scoped>
  .el-submenu [class^="el-icon-"] {
    text-align: left;
  }
</style>
