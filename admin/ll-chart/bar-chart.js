import Chart from "./chart.js";

class BarChart extends Chart {
    constructor(data, containerId) {
        super(data, containerId);
        this.padding = 60;
        this.barColor = "#0073aa";
        // Formatter for Swedish weekday names (short form, e.g., "mån", "tis")
        this.weekdayFormatter = new Intl.DateTimeFormat('sv-SE', { weekday: 'short' });
    }

    createChart() {
        this.createCanvas();

        if (!this.ctx) {
            console.error("Canvas context is not available.");
            return;
        }

        this.drawChart();
    }

    updateChart(newData) {
        this.data = newData;

        if (!this.ctx) {
            console.error("Canvas context is not available.");
            return;
        }

        // Clear canvas before redrawing
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
        this.drawChart();
    }

    drawChart() {
        const { labels, values } = this.data;

        if (!labels || !values || labels.length === 0 || values.length === 0) {
            this.drawNoDataMessage("No data available for this period");
            return;
        }

        // Check if all values are zero
        const hasData = values.some(value => value > 0);
        if (!hasData) {
            this.drawNoDataMessage("No visits recorded for this period");
            return;
        }

        // Calculate chart dimensions
        const chartWidth = this.canvas.width - (this.padding * 2);
        const chartHeight = this.canvas.height - (this.padding * 2);

        // Calculate value ranges
        const maxValue = Math.max(...values);
        const minValue = 0; // for bar charts, start at zero
        const valueRange = maxValue - minValue || 1; // Prevent division by zero

        // Draw background
        this.drawBackground();

        // Draw grid lines
        this.drawGrid(chartWidth, chartHeight, maxValue, minValue);

        // Draw axes
        this.drawAxes(chartWidth, chartHeight);

        // Draw bars
        this.drawBars(labels, values, chartWidth, chartHeight, maxValue, minValue, valueRange);

        // Draw labels (including weekday names)
        this.drawLabels(labels, chartWidth, maxValue, minValue);
    }

    drawBackground() {
        this.ctx.fillStyle = "#fafafa";
        this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);
    }

    drawGrid(chartWidth, chartHeight, maxValue, minValue) {
        this.ctx.strokeStyle = "#e0e0e0";
        this.ctx.lineWidth = 1;
        this.ctx.setLineDash([2, 2]);

        // Horizontal grid lines (for values)
        const gridLines = 5;
        for (let i = 0; i <= gridLines; i++) {
            const y = this.padding + (chartHeight / gridLines) * i;
            this.ctx.beginPath();
            this.ctx.moveTo(this.padding, y);
            this.ctx.lineTo(this.padding + chartWidth, y);
            this.ctx.stroke();
        }

        // Vertical grid lines (for categories)
        const { labels } = this.data;
        const stepX = chartWidth / labels.length;
        for (let i = 0; i <= labels.length; i++) {
            const x = this.padding + stepX * i;
            this.ctx.beginPath();
            this.ctx.moveTo(x, this.padding);
            this.ctx.lineTo(x, this.padding + chartHeight);
            this.ctx.stroke();
        }

        this.ctx.setLineDash([]);
    }

    drawAxes(chartWidth, chartHeight) {
        this.ctx.strokeStyle = "#333";
        this.ctx.lineWidth = 2;

        // Y-axis
        this.ctx.beginPath();
        this.ctx.moveTo(this.padding, this.padding);
        this.ctx.lineTo(this.padding, this.padding + chartHeight);
        this.ctx.stroke();

        // X-axis
        this.ctx.beginPath();
        this.ctx.moveTo(this.padding, this.padding + chartHeight);
        this.ctx.lineTo(this.padding + chartWidth, this.padding + chartHeight);
        this.ctx.stroke();
    }

    drawBars(labels, values, chartWidth, chartHeight, maxValue, minValue, valueRange) {
        const barCount = labels.length;
        const stepX = chartWidth / barCount;
        const barWidth = stepX * 0.6; // 60% of the step for spacing

        this.ctx.fillStyle = this.barColor;

        for (let i = 0; i < values.length; i++) {
            const x = this.padding + stepX * i + (stepX - barWidth) / 2;
            const normalizedValue = (values[i] - minValue) / valueRange;
            const barHeight = normalizedValue * chartHeight;
            const y = this.padding + chartHeight - barHeight;

            // Draw the bar
            this.ctx.fillRect(x, y, barWidth, barHeight);

            // Draw value label above each bar
            this.ctx.fillStyle = "#666";
            this.ctx.font = "12px -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
            this.ctx.textAlign = "center";
            this.ctx.fillText(
                values[i].toString(),
                x + barWidth / 2,
                y - 8
            );

            // Reset fill color for next bar
            this.ctx.fillStyle = this.barColor;
        }
    }

    drawLabels(labels, chartWidth, maxValue, minValue) {
        // We'll draw weekday names on one line, and the (possibly shortened) label below it

        const stepX = chartWidth / labels.length;
        const maxLabels = Math.floor(chartWidth / 80); // Show fewer labels on small screens
        const labelStep = Math.ceil(labels.length / maxLabels) || 1;

        // First, draw weekday names ("mån", "tis", "ons", etc.)
        this.ctx.fillStyle = "#666";
        this.ctx.font = "12px -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
        this.ctx.textAlign = "center";

        for (let i = 0; i < labels.length; i += labelStep) {
            const rawLabel = labels[i];
            let dayName = "";

            // Try parsing the label as a date string
            const dateObj = new Date(rawLabel);
            if (!isNaN(dateObj)) {
                dayName = this.weekdayFormatter.format(dateObj);
            } else {
                // Fallback: if label is not a valid date, leave dayName empty
                dayName = "";
            }

            // X position is centered in the bar slot
            const x = this.padding + stepX * i + stepX / 2;
            // Draw the weekday name a bit above the bottom
            this.ctx.fillText(dayName, x, this.canvas.height - 34);
        }

        // Next, draw the (possibly shortened) original labels one line below
        for (let i = 0; i < labels.length; i += labelStep) {
            const x = this.padding + stepX * i + stepX / 2;
            const label = this.formatLabel(labels[i]);
            this.ctx.fillText(label, x, this.canvas.height - 20);
        }

        // Finally, draw Y-axis labels (values)
        this.ctx.textAlign = "right";
        const gridLines = 5;
        for (let i = 0; i <= gridLines; i++) {
            const value = minValue + (maxValue - minValue) * (1 - i / gridLines);
            const y = this.padding + (this.canvas.height - this.padding * 2) / gridLines * i;
            this.ctx.fillText(Math.round(value).toString(), this.padding - 10, y + 4);
        }
    }

    formatLabel(label) {
        // Shorten long labels
        if (typeof label === 'string' && label.length > 10) {
            return label.substring(0, 8) + '...';
        }
        return label;
    }

    drawNoDataMessage(message = "No data available for this period") {
        this.drawBackground(); // Draw background first

        this.ctx.fillStyle = "#666";
        this.ctx.font = "16px -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
        this.ctx.textAlign = "center";
        this.ctx.textBaseline = "middle";
        this.ctx.fillText(
            message,
            this.canvas.width / 2,
            this.canvas.height / 2
        );
    }
}

export default BarChart;
