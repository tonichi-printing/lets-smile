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
      <v-chip
        v-if="showNiceSmile"
        class="display-1"
        color="orange"
        text-color="white"
        large
      >
        <v-icon left>mdi-star</v-icon>
          Nice Smile!
        <v-icon right>mdi-star</v-icon>
      </v-chip>
      <v-chip
        v-else
        class="display-1"
        color="blue"
        text-color="white"
        large
      >
        Smile Please 🐹
      </v-chip>
      <v-spacer />
      <span class="display-2 pink--text">
          Counter: {{ smilesCounter }} 😀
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
          <v-card
            ref="videoCard"
            :max-width="cardSize.width"
            :max-height="cardSize.height"
          >
            <video
              id="video"
              :width="cardSize.width"
              :height="cardSize.height"
              autoplay
              muted
            />
            <v-overlay
              opacity="0"
              absolute
              id="overlay"
              z-index="3"
            >
            <span class="display-4">
              {{ emojis[currentExpression] }}
            </span>
            </v-overlay>
          </v-card>
        </v-layout>
      </v-container>
    </v-content>
    <v-footer
      app
    >
      <v-sheet
        max-width="100%"
      >
        <v-slide-group
          multiple
          show-arrows
        >
          <v-slide-item
            v-for="recentSmilingFace in recentSmilingFaces"
            :key="recentSmilingFace.takenAt"
            v-slot:default="{ active, toggle }"
          >
            <recent-face-canvas
              :recent-smiling-face="recentSmilingFace"
            />
          </v-slide-item>
        </v-slide-group>
      </v-sheet>
    </v-footer>
  </v-app>
</template>

<script>
import RecentFaceCanvas from './components/RecentFaceCanvas.vue'

import * as faceapi from 'face-api.js';

const CONTINUOUS_SMILE_THRESHOLD = 3;
const MINIMUM_TIME_INTERVAL_BETWEEN_PHOTOS = 2 * 1000; //ms
const UPLOAD_PHOTOS_AFTER = 30 * 1000; //ms
const SMILE_THRESHOLD = 0.99;

export default {
  components: {
    RecentFaceCanvas,
  },
  props: {
    source: String,
  },
  data: () => ({
    video: null,
    canvas: null,
    continuousSmilesCounter: 0,
    lastPhotoTakenAt: 0,
    smilesCounter: 0,
    currentFrame: null,
    recentSmilingFaces: [],
    emojis: {
      neutral: '😐',
      happy: '😀',
      sad: '😢',
      surprised: '😮',
      angry: '😠',
      disgusted: '😖',
      fearful: '😱',
    },
    currentExpression: null,
    cardSize: {
      width: 1000,
      height: 750
    },
    showNiceSmile: false,
  }),
  mounted() {
    this.detectFacesOnVideoPlay();
    this.loadModels()
      .then(this.startVideo);
    this.uploadAndClearPhotosPeriodically();
    this.updateSmileCounterFromLocalStorage();
  },
  watch: {
    smilesCounter(newValue) {
      localStorage.smilesCounter = newValue;
    },
    showNiceSmile(newValue) {
      if (newValue === true) {
        setTimeout(() => {
          this.showNiceSmile = false;
        }, 2000)
      }
    },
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
      faceapi.matchDimensions(this.canvas, this.cardSize);
    },
    async detectFacesAndDraw() {
      this.updateCurrentFrame();
      // let startTime = (new Date()).getTime();
      let detections = await faceapi.detectSingleFace(this.currentFrame,
        new faceapi.TinyFaceDetectorOptions())
          .withFaceLandmarks()
          .withFaceExpressions(); // detectSingleFace().withFaceLandmarks().withFaceExpressions() takes about 100ms
      // let endTime = (new Date()).getTime();
      // console.log(endTime - startTime);
      this.clearCanvas();
      this.showFaceEmoji(detections);
      if (typeof detections !== 'undefined') {
        this.captureContinuouslySmilingFace(detections);
        this.drawDetections(detections);
      }
    },
    showFaceEmoji(detections) {
      if (typeof detections === 'undefined' || typeof detections.expressions === 'undefined') {
        this.currentExpression = null;
      } else {
        let expressions = detections.expressions;
        this.currentExpression =
        Object.keys(expressions).reduce( (a, b) => expressions[a] > expressions[b] ? a : b);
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
      if (detections.expressions.happy >= SMILE_THRESHOLD) {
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
      this.lastPhotoTakenAt = (new Date()).getTime();
      this.playShutterSound();
      this.showNiceSmile = true;
      this.cropFaceFromCurrentFrame(detections);
      this.smilesCounter++;
      this.continuousSmilesCounter = 0;
    },
    playShutterSound() {
      let soundFile = 'Camera-Shutter-Click-SoundBible.com-228518582.mp3';
      let audio = new Audio(soundFile);
      audio.play();
    },
    cropFaceFromCurrentFrame(detections) {
      let faceBox = detections.detection.box;

      let missingHeadHeight = faceBox.height * 0.4;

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
      let recentSmilingFace = {
        canvas: canvas,
        takenAt: this.lastPhotoTakenAt,
      };
      this.recentSmilingFaces.unshift(recentSmilingFace);
    },
    updateCurrentFrame() {
      let canvas = document.createElement('canvas');
      canvas.height = this.cardSize.height;
      canvas.width = this.cardSize.width;
      let context = canvas.getContext('2d');
      context.drawImage(this.video, 0, 0, canvas.width, canvas.height);
      this.currentFrame = canvas;
    },
    drawDetections(detections) {
      const resizedDetections = faceapi.resizeResults(detections, this.cardSize);
      faceapi.draw.drawDetections(this.canvas, resizedDetections);
      faceapi.draw.drawFaceLandmarks(this.canvas, resizedDetections);
      faceapi.draw.drawFaceExpressions(this.canvas, resizedDetections);
    },
    clearCanvas() {
      this.canvas.getContext('2d').clearRect(0, 0, this.canvas.width, this.canvas.height);
    },
    loadModels() {
      return Promise.all([
          faceapi.nets.tinyFaceDetector.loadFromUri('models'),
          faceapi.nets.faceLandmark68Net.loadFromUri('models'),
          faceapi.nets.faceRecognitionNet.loadFromUri('models'),
          faceapi.nets.faceExpressionNet.loadFromUri('models'),
        ]);
    },
    startVideo() {
      navigator.getUserMedia(
        { video : {} },
        stream => this.video.srcObject = stream,
        error => console.log(error)
      )
    },
    uploadAndClearPhotosPeriodically() {
      setInterval(this.uploadAndClearPhotos, 2000);
    },
    uploadAndClearPhotos() {
      for (let i = 0; i < this.recentSmilingFaces.length; i++) {
        if (this.isOldPhoto(this.recentSmilingFaces[i])) {
          this.uploadAndClearPhoto(this.recentSmilingFaces[i]);
        }
      }
    },
    isOldPhoto(recentSmilingFace) {
      let timeNow = (new Date()).getTime();
      if (timeNow - recentSmilingFace.takenAt > UPLOAD_PHOTOS_AFTER) {
        return true;
      } else {
        return false;
      }
    },
    uploadAndClearPhoto(recentSmilingFace) {
      this.uploadPhoto(recentSmilingFace)
        .then(this.clearPhoto(recentSmilingFace));
    },
    uploadPhoto(recentSmilingFace) {
      let fullQualitySmilingFace = recentSmilingFace.canvas.toDataURL('image/jpeg', 1.0);
      return axios.post('api/store-image', {
        image: fullQualitySmilingFace,
      })
    },
    clearPhoto(recentSmilingFace) {
      let index = this.recentSmilingFaces.findIndex((face) => {
        if (face.takenAt === recentSmilingFace.takenAt) {
          return true;
        }
      });
      this.recentSmilingFaces.splice(index, 1);
    },
    updateSmileCounterFromLocalStorage() {
      if (localStorage.smilesCounter) {
        this.smilesCounter = localStorage.smilesCounter;
      }
    },
  },
};
</script>

<style>
canvas {
  position: absolute;
}

.v-overlay__content {
  position: absolute !important;
  top: 0;
  right: 0;
}
</style>
