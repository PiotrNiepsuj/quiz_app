// Author: Ignacy Aleksander Setlak

function howLongAgo(createdAt, updatedAt=null) {

    let prefix = ''
    let utcDateString

    if (updatedAt === null) {
        utcDateString = createdAt
    }
    else{
        utcDateString = updatedAt
        prefix = 'updated '
    }

    // creating a date object, replacing ' ' with 'T' and adding 'Z' to avoid problems in stupid browsers
    let date = new Date(utcDateString.replace(' ', 'T') + 'Z');

    let howLongInMs = new Date() - date

    if (howLongInMs >= 86400000) {
        return prefix + date.toLocaleDateString()
    }

    if (howLongInMs >= 3600000) {
        const hours = Math.floor(howLongInMs / 3600000)
        return prefix + `${hours} ${hours === 1 ? 'hour' : 'hours'} ago`
    }

    if (howLongInMs >= 60000) {
        const mins = Math.floor(howLongInMs / 60000)
        return prefix + `${mins} ${mins === 1 ? 'minute' : 'minutes'} ago`
    }

    return prefix + 'just now'
}

export default howLongAgo
