<template>
  <v-app id="inspire">
    <v-app-bar
      app
      color="white"
      dark
    >
      <v-toolbar-title>
        <span class="pink--text">
          🙃 Let's smile 😀
        </span>
      </v-toolbar-title>
    </v-app-bar>

    <v-content>
      <v-container
        fluid
        fill-height
      >
        <v-layout
          align-center
          justify-center
        >
          <v-flex text-center>
              <video id="video" width="720" height="560" autoplay muted></video>
          </v-flex>
        </v-layout>
      </v-container>
    </v-content>
  </v-app>
</template>

<script>
import * as faceapi from 'face-api.js';

export default {
  props: {
    source: String,
  },
  data: () => ({
    video: null,
  }),
  mounted() {
    this.video = document.getElementById('video');
    this.startVideo();
    console.log(faceapi.nets);
  },
  methods: {
    startVideo() {
      navigator.getUserMedia(
        { video : {} },
        stream => this.video.srcObject = stream,
        error => console.log(error)
      )
    },
  },
};
</script>