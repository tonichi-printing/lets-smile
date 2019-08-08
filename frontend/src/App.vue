<template>
  <v-app id="inspire">
    <v-app-bar
      app
      color="white"
      dark
    >
      <v-toolbar-title>
        <span class="display-1 pink--text">
          🙃 Let's smile 😀
        </span>
      </v-toolbar-title>
      <v-spacer/>
      <span class="display-2 pink--text">
          {{ smilesCounter }} 😀
      </span>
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
              opacity="0"
              absolute
              id="overlay"
            >
            </v-overlay>
          </v-card>
        </v-layout>
      </v-container>
    </v-content>
    <v-footer
      app
    >
      <v-spacer />
      <v-card width="200" height="200" >
        <canvas id="smiling-face-canvas" width="200" height="200" style="border:1px solid #000000;" />
      </v-card>
      <v-spacer />
    </v-footer>
  </v-app>
</template>

<script>
import * as faceapi from 'face-api.js';

const CONTINUOUS_SMILE_THRESHOLD = 3;
const MINIMUM_TIME_INTERVAL_BETWEEN_PHOTOS = 2000; //ms

export default {
  props: {
    source: String,
  },
  data: () => ({
    video: null,
    canvas: null,
    smilingFaceCanvas: null,
    displaySize: {
      width: 1000,
      height: 800,
    },
    continuousSmilesCounter: 0,
    lastPhotoTakenAt: 0,
    smilesCounter: 0,
    currentFrame: null,
    latestSmilingFace: null,
  }),
  mounted() {
    this.smilingFaceCanvas = document.getElementById('smiling-face-canvas');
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
      this.updateCurrentFrame();
      let detections = await faceapi.detectSingleFace(this.currentFrame,
        new faceapi.TinyFaceDetectorOptions())
          .withFaceLandmarks()
          .withFaceExpressions(); // detectSingleFace().withFaceLandmarks().withFaceExpressions() takes about 100ms
      this.clearCanvas();
      if (typeof detections !== 'undefined') {
        this.captureContinuouslySmilingFace(detections);
        this.drawDetections(detections);
      }
    },
    captureContinuouslySmilingFace(detections) {
      if (this.isContinuouslySmilingFace(detections)) {
        if (this.lastPhotoWasTakenRecently() === false) {
          this.capturePhoto(detections);
        }
      }
    },
    isContinuouslySmilingFace(detections) {
      if (this.isSmilingFace(detections)) {
        this.continuousSmilesCounter++;
      } else {
        this.continuousSmilesCounter = 0;
      }
      if (this.continuousSmilesCounter >= CONTINUOUS_SMILE_THRESHOLD ) {
        return true;
      } else {
        return false;
      }
    },
    isSmilingFace(detections) {
      if (detections.expressions.happy > 0.9) {
        return true;
      } else {
        return false;
      }
    },
    lastPhotoWasTakenRecently() {
      let currentTime = (new Date()).getTime();
      if (currentTime - this.lastPhotoTakenAt < MINIMUM_TIME_INTERVAL_BETWEEN_PHOTOS) {
        return true;
      } else {
        return false;
      }
    },
    capturePhoto(detections) {
      this.cropFaceFromCurrentFrame(detections);
      this.showSmilingFaceOnly();
      this.storePhoto();
      this.smilesCounter++
      this.continuousSmilesCounter = 0;
      this.lastPhotoTakenAt = (new Date()).getTime();
    },
    cropFaceFromCurrentFrame(detections) {
      let faceBox = detections.detection.box;

      let missingHeadHeight = faceBox.height * 0.4;
      console.log('Face height is: ', faceBox.height);
      console.log('Face width is: ', faceBox.width);

      let canvas = document.createElement('canvas');
      canvas.height = faceBox.height + missingHeadHeight;
      canvas.width = faceBox.width;
      let context = canvas.getContext('2d');
      context.drawImage(
        this.currentFrame,
        faceBox.left,
        faceBox.top - missingHeadHeight,
        faceBox.width,
        faceBox.height + missingHeadHeight,
        0,
        0,
        faceBox.width,
        faceBox.height + missingHeadHeight);
      this.latestSmilingFace = canvas;
    },
    showSmilingFaceOnly() {
      let context = this.smilingFaceCanvas.getContext('2d');
      context.clearRect(0, 0, 200, 200);
      context.drawImage(this.latestSmilingFace, 0, 0, 200, 200);
    },
    storePhoto() {
      let fullQualitySmilingFace = this.latestSmilingFace.toDataURL('image/jpeg', 1.0);
      axios.post('api/store-image', {
        image: fullQualitySmilingFace,
      })
        .then ((response) => {
          console.log(response.data);
        });
    },
    updateCurrentFrame() {
      let canvas = document.createElement('canvas');
      canvas.height = this.displaySize.height;
      canvas.width = this.displaySize.width;
      let context = canvas.getContext('2d');
      context.drawImage(this.video, 0, 0, canvas.width, canvas.height);
      this.currentFrame = canvas;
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
