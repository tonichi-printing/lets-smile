<template>
  <v-card
    class="ma-4"
    height="200"
    width="200"
  >
    <v-layout
      align-center
      fill-height
      justify-center
    >
      <canvas ref="canvas" width="200" height="200" style="border:1px solid #000000;" />
    </v-layout>
  </v-card>
</template>


<script>
export default {
  props: {
    recentSmilingFace: {
      type: Object,
      default: null,
    },
  },
  mounted() {
    this.showSmilingFaceOnly();
  },
  methods: {
    showSmilingFaceOnly() {
      let smilingFaceCanvas = this.$refs.canvas;
      let context = smilingFaceCanvas.getContext('2d');
      context.clearRect(0, 0, 200, 200);
      context.drawImage(this.recentSmilingFace.canvas, 0, 0, 200, 200);
    },
  },
}
</script>
