import ApexCharts from 'apexcharts'
import { theme } from '../app'

function readList(element, key) {
    try {
        const value = JSON.parse(element.dataset[key] || '[]')
        return Array.isArray(value) ? value : []
    } catch (error) {
        console.error(`Dashboard chart: cannot read ${key} data.`, error)
        return []
    }
}

function formatAxis(symbol, value) {
    return `${symbol}${Number(value).toLocaleString(undefined, { maximumFractionDigits: 0 })}`
}

function formatAmount(symbol, value) {
    return `${symbol}${Number(value).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`
}

document.addEventListener('DOMContentLoaded', () => {
    const element = document.getElementById('dashboardRevenueChart')
    if (!element) return

    const labels = readList(element, 'labels')
    const revenue = readList(element, 'revenue')
    const symbol = element.dataset.currency || ''

    // ApexCharts is used directly here: the shared wrapper deep-clones its
    // options, which drops the label and tooltip formatter functions.
    const chart = new ApexCharts(element, {
        chart: {
            height: 300,
            type: 'area',
            toolbar: { show: false },
            zoom: { enabled: false },
        },
        series: [{ name: 'Revenue', data: revenue }],
        dataLabels: { enabled: false },
        stroke: { width: 2, curve: 'smooth' },
        colors: [theme('chart-primary')],
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.35,
                opacityTo: 0.05,
                stops: [0, 90, 100],
            },
        },
        xaxis: {
            categories: labels,
            tickAmount: 6,
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: {
                rotate: 0,
                hideOverlappingLabels: true,
                style: { fontSize: '12px' },
            },
        },
        yaxis: {
            labels: {
                formatter: (value) => formatAxis(symbol, value),
            },
        },
        tooltip: {
            y: {
                formatter: (value) => formatAmount(symbol, value),
            },
        },
        grid: {
            borderColor: theme('chart-border-color'),
            padding: { bottom: 0 },
        },
        responsive: [
            {
                breakpoint: 768,
                options: {
                    xaxis: {
                        labels: {
                            rotate: -45,
                            rotateAlways: true,
                            hideOverlappingLabels: false,
                        },
                    },
                },
            },
        ],
    })

    chart.render()
})
