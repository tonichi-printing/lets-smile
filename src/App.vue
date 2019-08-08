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
          <v-card width="1000" height="800" >
            <video id="video" width="1000" height="800" autoplay muted />
            <v-overlay
              :absolute="absolute"
              :value="overlay"
            >
            </v-overlay>
          </v-card>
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
    overlay: true,
    absolute: true,
  }),
  mounted() {
    this.video = document.getElementById('video');
    Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
      // faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
      // faceapi.nets.faceRecognitionNet.loadFromUri('/models'),
      // faceapi.nets.faceExpressionNet.loadFromUri('/models'),
    ]).then(this.startVideo);

    console.log(faceapi.nets);

    this.video.addEventListener('play', () => {
    console.log('Video has started playing!');
    const canvas = faceapi.createCanvasFromMedia(this.video);
    document.getElementById('smile').appendChild(canvas);
    // document.body.append(canvas);
    const displaysize = { width: this.video.width, height: this.video.height};
    faceapi.matchDimensions(canvas, displaysize);
    setInterval(async () => {
      const detections = await faceapi.detectAllFaces(this.video,
        new faceapi.TinyFaceDetectorOptions())
          .withFaceLandmarks()
          .withFaceExpressions();
      console.log(detections);
      const resizedDetections = faceapi.resizeResults(detections, displaysize);
      canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
      faceapi.draw.drawDetections(canvas, resizedDetections);
      faceapi.draw.drawFaceLandmarks(canvas, resizedDetections);
      faceapi.draw.drawFaceExpressions(canvas, resizedDetections);
    }, 100);
  });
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

<style>
canvas {
  position: absolute;
}
</style>
