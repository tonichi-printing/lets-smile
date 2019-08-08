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
          <v-card :width="displaySize.width" :height="displaySize.height" >
            <video id="video" :width="displaySize.width" :height="displaySize.height" autoplay muted />
            <v-overlay
              opacity="0.5"
              absolute
              id="overlay"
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
    canvas: null,
    displaySize: {
      width: 1000,
      height: 800,
    }
  }),
  mounted() {
    this.detectFacesOnVideoPlay();
    this.loadModels()
      .then(this.startVideo);
  },
  methods: {
    detectFacesOnVideoPlay() {
      this.video = document.getElementById('video');
      this.video.addEventListener('play', () => {
        this.createCanvas();
        setInterval(this.detectFacesAndDraw, 100);
      });
    },
    createCanvas() {
      this.canvas = faceapi.createCanvasFromMedia(this.video);
      document.getElementById('overlay').appendChild(this.canvas);
      faceapi.matchDimensions(this.canvas, this.displaySize);
    },
    async detectFacesAndDraw() {
      const detections = await faceapi.detectAllFaces(this.video,
        new faceapi.TinyFaceDetectorOptions())
          .withFaceLandmarks()
          .withFaceExpressions();
      // console.log(detections);
      this.drawDetections(detections);
    },
    drawDetections(detections) {
      const resizedDetections = faceapi.resizeResults(detections, this.displaySize);
      faceapi.draw.drawDetections(this.canvas, resizedDetections);
      faceapi.draw.drawFaceLandmarks(this.canvas, resizedDetections);
      faceapi.draw.drawFaceExpressions(this.canvas, resizedDetections);
    },
    clearCanvas() {
      this.canvas.getContext('2d').clearRect(0, 0, this.canvas.width, this.canvas.height);
    },
    loadModels() {
      return Promise.all([
          faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
          faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
          faceapi.nets.faceRecognitionNet.loadFromUri('/models'),
          faceapi.nets.faceExpressionNet.loadFromUri('/models'),
        ]);
    },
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
