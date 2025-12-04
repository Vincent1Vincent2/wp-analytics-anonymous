export default class Chart {
  constructor(data, containerId) {
    if (new.target === Chart) {
      throw new TypeError("Cannot construct Abstract instances directly");
    }
    this.data = data;
    this.containerId = containerId;
    this.canvas = null;
    this.ctx = null;
    this.chart = null;
  }

  createCanvas() {
    // Find the container element
    const container = document.getElementById(this.containerId);
    if (!container) {
      throw new Error(`Container with ID '${this.containerId}' not found.`);
    }

    // Remove any existing content to avoid duplicates
    container.innerHTML = "";

    // Create a new canvas element
    this.canvas = document.createElement("canvas");

    // Set the canvas to fill the container using CSS
    this.canvas.style.width = "100%";
    this.canvas.style.height = "100%";

    // Set the actual canvas width and height to match the container's dimensions
    // This ensures that the drawing area is properly scaled.
    this.canvas.width = container.clientWidth;
    this.canvas.height = container.clientHeight;

    container.appendChild(this.canvas);
    this.ctx = this.canvas.getContext("2d");
  }

  createChart() {
    throw new Error("Method 'createChart()' must be implemented.");
  }

  updateChart(newData) {
    throw new Error("Method 'updateChart()' must be implemented.");
  }

  destroyChart() {
    if (this.canvas) {
      this.canvas.remove();
      this.canvas = null;
      this.ctx = null;
      this.chart = null;
    }
  }
}
